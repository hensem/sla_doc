<?php

namespace App\Services\Applications;

use App\Models\EForm\Channel;
use App\Models\EForm\ChannelPic;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Config;

class EmailService
{
    /**
     * Send urgent reminder email
     *
     * @param string $submissionId The submission batch ID
     * @param int $sla The SLA value in days
     * @param string $channel The channel name
     * @return array Result with success/error status
     */
    public function sendUrgentReminderEmail(string $submissionId, int $sla, string $channel): array
    {
        try {
            // Get channel emails from database using code column
            $channelRecord = Channel::where('code', $channel)->first();
            
            if (!$channelRecord) {
                // Fallback to file-based approach
                $channelEmailsPath = storage_path('email_template/channel_emails.php');
                if (!file_exists($channelEmailsPath)) {
                    return [
                        'success' => false,
                        'message' => 'Channel not found in database and no file configuration available'
                    ];
                }
                
                $channelEmails = include $channelEmailsPath;
                
                if (!isset($channelEmails[$channel])) {
                    return [
                        'success' => false,
                        'message' => "Channel '{$channel}' not found in email configuration"
                    ];
                }
                
                $originalEmails = $channelEmails[$channel];
            } else {
                $originalEmails = $channelRecord->channelPics()->pluck('email')->toArray();
                
                if (empty($originalEmails)) {
                    return [
                        'success' => false,
                        'message' => "No email addresses found for channel '{$channel}'"
                    ];
                }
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
            
            // Create email template content
            $templateContent = $this->createEmailTemplate($submissionId, $sla);
            
            // FIXME: Comment this when move to Production
            // (2) Prepend testing notice with real email info
            $testingNoticePath = storage_path('email_template/channel_email_for_testing.txt');
            if (file_exists($testingNoticePath)) {
                $testingNotice = file_get_contents($testingNoticePath);
                $testingNotice = str_replace('<%real_email%>', implode(', ', $originalEmails), $testingNotice);
                $templateContent = $testingNotice . "\n\n" . $templateContent;
            }
            
            $subject = 'Urgent Reminder';
            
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
                'subject' => $subject
            ]);
            
            return [
                'success' => true,
                'message' => 'Email sent successfully',
                'recipients' => $toEmails
            ];
        } catch (\Exception $e) {
            Log::error('Failed to send urgent reminder email', [
                'submission_id' => $submissionId,
                'sla' => $sla,
                'channel' => $channel,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Failed to send email: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Create email template content with replaced variables
     *
     * @param string $submissionId The submission batch ID
     * @param int $sla The SLA value in days
     * @return string The email template content
     */
    private function createEmailTemplate(string $submissionId, int $sla): string
    {
        try {
            // Define the template path
            $templatePath = storage_path('email_template/urgent_reminder.txt');
            
            // Check if template exists
            if (!file_exists($templatePath)) {
                Log::error('Email template not found', ['path' => $templatePath]);
                return "Template not found at: {$templatePath}";
            }
            
            // Read template content
            $templateContent = file_get_contents($templatePath);
            
            Log::info('Template loaded successfully', [
                'path' => $templatePath,
                'content_length' => strlen($templateContent)
            ]);
            
            // Replace variables
            $emailContent = str_replace([
                '<%submission_id%>',
                '<%sla%>'
            ], [
                $submissionId,
                $sla
            ], $templateContent);
            
            return $emailContent;
        } catch (\Exception $e) {
            Log::error('Error creating email template', [
                'error' => $e->getMessage(),
                'submission_id' => $submissionId,
                'sla' => $sla
            ]);
            return "Error loading template: {$e->getMessage()}";
        }
    }
}