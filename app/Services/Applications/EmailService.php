<?php

namespace App\Services\Applications;

use App\Models\EForm\ChannelReminder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use PHPOnCouch\CouchClient;

class EmailService
{
    /**
     * Send urgent reminder email
     *
     * @param  string  $submissionId  The submission batch ID
     * @param  int  $sla  The SLA value in days
     * @param  string  $channel  The channel name
     * @return array Result with success/error status
     *
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     */
    public function sendUrgentReminderEmail(string $submissionId, int $sla, string $channel): array
    {
        try {
            return $this->sendUrgentReminderEmailInternal($submissionId, $sla, $channel);
        } catch (\Exception $e) {
            Log::error('Failed to send urgent reminder email', [
                'submission_id' => $submissionId,
                'sla' => $sla,
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to send email.',
            ];
        }
    }

    private function sendUrgentReminderEmailInternal(string $submissionId, int $sla, string $channel): array
    {
        $emailContext = $this->resolveEmailRecipients($channel);
        if (! $emailContext['success']) {
            return $emailContext;
        }

        $originalEmails = $emailContext['emails'];
        $toEmails = $this->resolveTargetEmails($originalEmails);
        $channelReminder = $this->getActiveManualReminder($channel);
        $templateContent = $this->buildFinalTemplate($submissionId, $sla, $channelReminder, $originalEmails);
        $subject = $channelReminder ? $channelReminder->subject : 'Urgent Reminder';

        $this->dispatchEmail($toEmails, $subject, $templateContent);
        $this->logSendSuccess($submissionId, $sla, $channel, $toEmails, $subject);

        return [
            'success' => true,
            'message' => 'Email sent successfully',
            'recipients' => $toEmails,
        ];
    }

    private function resolveEmailRecipients(string $channel): array
    {
        try {
            $couchClient = new CouchClient(config('database.connections.cdb_master.url'), 'channel_settings');
            $doc = $couchClient->getDoc($channel);
            $slaPic = $this->extractSlaPic($doc);
            if (empty($slaPic)) {
                return [
                    'success' => false,
                    'message' => "No SLA_PIC found for channel '{$channel}'",
                ];
            }

            $parsedEmails = array_filter(array_map('trim', explode(',', $slaPic)), static fn ($email) => $email !== '');
            $invalidEmails = array_values(array_filter($parsedEmails, static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) === false));
            $validEmails = array_values(array_filter($parsedEmails, static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false));

            if (! empty($invalidEmails)) {
                Log::warning('Invalid SLA_PIC email(s) found and excluded', [
                    'channel' => $channel,
                    'invalid_emails' => $invalidEmails,
                ]);
            }

            if (empty($validEmails)) {
                return [
                    'success' => false,
                    'message' => "No valid SLA_PIC email found for channel '{$channel}'",
                ];
            }

            return [
                'success' => true,
                'emails' => $validEmails,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to resolve SLA recipient emails', [
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => 'Unable to retrieve SLA recipient emails.',
            ];
        }
    }

    private function extractSlaPic(object $doc): ?string
    {
        if (isset($doc->onboard_setting) && isset($doc->onboard_setting->SLA_PIC)) {
            return $doc->onboard_setting->SLA_PIC;
        }

        if (isset($doc->SLA_PIC)) {
            return $doc->SLA_PIC;
        }

        return null;
    }

    private function resolveTargetEmails(array $originalEmails): array
    {
        // FIXME: Comment this when move to Production
        // (1) Replace emails with testing emails
        $testingEmailsPath = storage_path('email_template/channel_emails_for_testing.php');
        if (file_exists($testingEmailsPath)) {
            return include $testingEmailsPath;
        }

        return $originalEmails;
    }

    private function prependTestingNotice(string $templateContent, array $originalEmails): string
    {
        // FIXME: Comment this when move to Production
        // (2) Prepend testing notice with real email info
        $testingNoticePath = storage_path('email_template/channel_email_for_testing.txt');
        if (! file_exists($testingNoticePath)) {
            return $templateContent;
        }

        $testingNotice = file_get_contents($testingNoticePath);
        $testingNotice = str_replace('<%real_email%>', implode(', ', $originalEmails), $testingNotice);

        return $testingNotice."\n\n".$templateContent;
    }

    private function getActiveManualReminder(string $channel): ?ChannelReminder
    {
        $channelReminder = ChannelReminder::where('type', 'manual')
            ->where('channel', $channel)
            ->where('reminder_days', 0)
            ->where('status', 'active')
            ->first();

        Log::info('Channel reminder record used', [
            'channel' => $channel,
            'type' => 'manual',
            'subject' => $channelReminder ? $channelReminder->subject : null,
        ]);

        return $channelReminder;
    }

    private function buildFinalTemplate(string $submissionId, int $sla, ?ChannelReminder $channelReminder, array $originalEmails): string
    {
        $templateContent = $this->createEmailTemplate($submissionId, $sla, $channelReminder);

        return $this->prependTestingNotice($templateContent, $originalEmails);
    }

    private function dispatchEmail(array $toEmails, string $subject, string $templateContent): void
    {
        Mail::raw($templateContent, function ($message) use ($toEmails, $subject) {
            $message->to($toEmails)
                ->subject($subject);
        });
    }

    private function logSendSuccess(string $submissionId, int $sla, string $channel, array $toEmails, string $subject): void
    {
        Log::info('Urgent reminder email sent successfully', [
            'submission_id' => $submissionId,
            'sla' => $sla,
            'channel' => $channel,
            'to' => $toEmails,
            'subject' => $subject,
        ]);
    }

    /**
     * Create email template content with replaced variables
     *
     * @param  string  $submissionId  The submission batch ID
     * @param  int  $sla  The SLA value in days
     * @param  ChannelReminder|null  $channelReminder  The channel reminder record
     * @return string The email template content
     *
     * @SuppressWarnings(PHPMD.ElseExpression)
     */
    private function createEmailTemplate(string $submissionId, int $sla, $channelReminder = null): string
    {
        try {
            // Get template content from database or file
            if ($channelReminder && $channelReminder->body) {
                $templateContent = $channelReminder->body;
            } else {
                // Fallback to file
                $templatePath = storage_path('email_template/urgent_reminder.txt');

                if (! file_exists($templatePath)) {
                    Log::error('Email template not found', ['path' => $templatePath]);

                    return "Template not found at: {$templatePath}";
                }

                $templateContent = file_get_contents($templatePath);
            }

            Log::info('Template loaded successfully', [
                'source' => ($channelReminder && $channelReminder->body) ? 'database' : 'file',
                'content_length' => strlen($templateContent),
            ]);

            // Replace variables
            $emailContent = str_replace([
                '<%submission_id%>',
                '<%sla%>',
            ], [
                $submissionId,
                $sla,
            ], $templateContent);

            return $emailContent;
        } catch (\Exception $e) {
            Log::error('Error creating email template', [
                'error' => $e->getMessage(),
                'submission_id' => $submissionId,
                'sla' => $sla,
            ]);

            return "Error loading template: {$e->getMessage()}";
        }
    }
}
