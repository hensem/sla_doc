<?php

namespace App\Services\Applications;

use App\Models\EForm\Channel;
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
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @SuppressWarnings(PHPMD.ElseExpression)
     */
    public function sendUrgentReminderEmail(string $submissionId, int $sla, string $channel): array
    {
        try {
            // Get SLA_PIC from CouchDB
            try {
                $couchClient = new CouchClient(
                    config('database.connections.cdb_master.url'),
                    'channel_settings'
                );
                $doc = $couchClient->getDoc($channel);

                $slaPic = null;
                if (isset($doc->onboard_setting) && isset($doc->onboard_setting->SLA_PIC)) {
                    $slaPic = $doc->onboard_setting->SLA_PIC;
                } elseif (isset($doc->SLA_PIC)) {
                    $slaPic = $doc->SLA_PIC;
                }

                if (empty($slaPic)) {
                    return [
                        'success' => false,
                        'message' => "No SLA_PIC found for channel '{$channel}'",
                    ];
                }

                $parsedEmails = array_filter(array_map('trim', explode(',', $slaPic)), static fn ($email) => $email !== '');
                $invalidEmails = array_values(array_filter($parsedEmails, static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) === false));
                $originalEmails = array_values(array_filter($parsedEmails, static fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL) !== false));

                if (! empty($invalidEmails)) {
                    Log::warning('Invalid SLA_PIC email(s) found and excluded', [
                        'channel' => $channel,
                        'invalid_emails' => $invalidEmails,
                    ]);
                }

                if (empty($originalEmails)) {
                    return [
                        'success' => false,
                        'message' => "No valid SLA_PIC email found for channel '{$channel}'",
                    ];
                }
            } catch (\Exception $e) {
                return [
                    'success' => false,
                    'message' => "Channel '{$channel}' not found in CouchDB: {$e->getMessage()}",
                ];
            }

            // FIXME: Comment this when move to Production
            // (1) Replace emails with testing emails
            $testingEmailsPath = storage_path('email_template/channel_emails_for_testing.php');
            if (file_exists($testingEmailsPath)) {
                $testingEmails = include $testingEmailsPath;
                $toEmails = $testingEmails;
            } else {
                $toEmails = $originalEmails;
            }

            // Get email subject and body from database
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

            // Create email template content
            $templateContent = $this->createEmailTemplate($submissionId, $sla, $channelReminder);

            // FIXME: Comment this when move to Production
            // (2) Prepend testing notice with real email info
            $testingNoticePath = storage_path('email_template/channel_email_for_testing.txt');
            if (file_exists($testingNoticePath)) {
                $testingNotice = file_get_contents($testingNoticePath);
                $testingNotice = str_replace('<%real_email%>', implode(', ', $originalEmails), $testingNotice);
                $templateContent = $testingNotice."\n\n".$templateContent;
            }

            $subject = $channelReminder ? $channelReminder->subject : 'Urgent Reminder';

            // Send email to channel-specific recipients
            Mail::raw($templateContent, function ($message) use ($toEmails, $subject) {
                $message->to($toEmails)
                    ->subject($subject);
            });

            Log::info('Urgent reminder email sent successfully', [
                'submission_id' => $submissionId,
                'sla' => $sla,
                'channel' => $channel,
                'to' => $toEmails,
                'subject' => $subject,
            ]);

            return [
                'success' => true,
                'message' => 'Email sent successfully',
                'recipients' => $toEmails,
            ];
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
                'message' => 'Failed to send email: '.$e->getMessage(),
            ];
        }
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
