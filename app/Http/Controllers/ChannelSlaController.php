<?php

namespace App\Http\Controllers;

use App\Facades\CouchDb;
use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Models\EForm\Channel;
use App\Models\EForm\ChannelReminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPOnCouch\Exceptions\CouchException;
use PHPOnCouch\Exceptions\CouchNotFoundException;

class ChannelSlaController extends ApplicationBaseController
{
    /**
     * Get channel SLA configuration
     */
    public function show(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Get channel SLA configuration request.');

        try {
            // Validate channel_id or channel is present
            if (! $request->has('channel_id') && ! $request->has('channel')) {
                return response()->json([
                    'code' => 400,
                    'message' => 'Either channel_id or channel is required',
                ], 400);
            }

            // Get channel record
            if ($request->has('channel_id')) {
                $channelRecord = Channel::where('channel_id', $request->channel_id)->first();
            } else {
                $channelRecord = Channel::where('code', $request->channel)->first();
            }

            if (! $channelRecord) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Channel not found',
                ], 404);
            }

            $reminders = ChannelReminder::where('channel', $channelRecord->code)->get();

            $data = [
                'channel' => $channelRecord->code,
                'channel_id' => $channelRecord->channel_id,
                'breach' => $channelRecord->breached_days,
            ];

            // Add reminder data for each type
            foreach ($reminders as $reminder) {
                $data[$reminder->type.'_timeline'] = $reminder->reminder_days;
                $data[$reminder->type.'_subject'] = $reminder->subject;
                $data[$reminder->type.'_body'] = str_replace('\n', "\n", $reminder->body ?? '');
            }

            $this->logResponse('Get channel SLA configuration response.', $data);

            return response()->json($data);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching channel SLA configuration', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching channel SLA configuration.',
            ], 500);
        }
    }

    /**
     * Update channel SLA configuration
     */
    public function update(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Update channel SLA configuration request.');

        try {
            $required = ['reminder_id', 'type', 'reminder_days', 'title', 'subject', 'body', 'modified_by'];
            foreach ($required as $field) {
                if (! $request->has($field)) {
                    return response()->json([
                        'code' => 400,
                        'message' => "{$field} is required",
                    ], 400);
                }
            }

            if (! in_array($request->type, ['cron', 'manual'])) {
                return response()->json([
                    'code' => 400,
                    'message' => 'type must be cron or manual',
                ], 400);
            }

            $reminder = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $request->reminder_id)
                ->first();

            if (! $reminder) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Reminder not found',
                ], 404);
            }

            // Allow only one active manual reminder per channel.
            // Deleted manual reminders should not block a new active one.
            if ($request->type === 'manual') {
                $existingManual = \DB::connection('rds_eform')
                    ->table('channel_reminders')
                    ->where('channel', $reminder->channel)
                    ->where('type', 'manual')
                    ->where('status', 'active')
                    ->where('reminder_id', '!=', $request->reminder_id)
                    ->exists();

                if ($existingManual) {
                    return response()->json([
                        'code' => 400,
                        'message' => "Manual reminder for channel {$reminder->channel} already exists",
                    ], 400);
                }
            }

            $reminderDays = $request->type === 'manual' ? 0 : $request->reminder_days;

            \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $request->reminder_id)
                ->update([
                    'type' => $request->type,
                    'reminder_days' => $reminderDays,
                    'title' => $request->title,
                    'subject' => $request->subject,
                    'body' => $request->body,
                    'modified_by' => $request->modified_by,
                    'status' => 'active',
                    'updated_at' => now(),
                ]);

            $response = [
                'code' => 200,
                'message' => 'Channel SLA configuration updated successfully',
            ];

            $this->logResponse('Update channel SLA configuration response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            $this->logError($request, 'Error updating channel SLA configuration', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while updating channel SLA configuration.',
            ], 500);
        }
    }

    /**
     * Get all channels
     */
    public function getChannels(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Get all channels request.');

        try {
            $channels = Channel::select('channel_id as id', 'code as channel')->get();

            $this->logResponse('Get all channels response.', $channels->toArray());

            return response()->json($channels);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching channels', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching channels.',
            ], 500);
        }
    }

    /**
     * Get channels either by onboard type or from submission channels list
     */
    public function getChannel(Request $request, ?string $parameter = null): JsonResponse
    {
        $this->logRequest($request, 'Get channel list request.');

        try {
            // If parameter is provided, use onboard_type filter behavior.
            if ($parameter !== null && $parameter !== '') {
                $onboardType = $parameter;
                if (! in_array($onboardType, ['direct', 'manual', 'api'])) {
                    return response()->json([
                        'code' => 400,
                        'message' => 'onboard_type must be direct, manual or api',
                    ], 400);
                }

                $docs = CouchDb::connection('cdb_master')->find(
                    ['onboard_setting.onboard_type' => $onboardType],
                    'channel_settings',
                    ['fields' => ['_id', 'name']]
                );

                $result = [];
                foreach ($docs as $doc) {
                    $channelId = $doc['_id'] ?? null;
                    if (! $channelId) {
                        continue;
                    }

                    $result[] = [
                        'id' => $channelId,
                        'name' => $doc['name'] ?? $channelId,
                    ];
                }

                usort($result, fn ($a, $b) => strcmp((string) $a['name'], (string) $b['name']));

                $this->logResponse('Get channels by onboard type response.', $result);

                return response()->json($result);
            }

            // If parameter is missing, get distinct channels from submissions
            // then map id/name from channel_settings document by id.
            $channels = \DB::connection('rds_eform')
                ->table('channel_application_submission')
                ->select('channel')
                ->distinct()
                ->orderBy('channel')
                ->pluck('channel');

            $result = [];
            foreach ($channels as $channelId) {
                $name = $channelId;
                try {
                    $doc = CouchDb::connection('cdb_master')->getDoc($channelId, 'channel_settings');
                    if (isset($doc['name']) && ! empty($doc['name'])) {
                        $name = $doc['name'];
                    }
                } catch (\Exception $e) {
                    // If channel settings not found, keep channel id as name
                }

                $result[] = [
                    'id' => $channelId,
                    'name' => $name,
                ];
            }

            $this->logResponse('Get distinct channels response.', $result);

            return response()->json($result);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching channel list', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching channels.',
            ], 500);
        }
    }

    /**
     * Get channel SLA configuration from CouchDB and MySQL
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getChannelSla(Request $request, ?string $channel = null): JsonResponse
    {
        $this->logRequest($request, 'Get channel SLA new request.');

        try {
            // Validate channel parameter is present
            $channel = $channel ?? $request->input('channel');
            if (empty($channel)) {
                return response()->json([
                    'code' => 400,
                    'message' => 'Channel parameter is required',
                ], 400);
            }

            // Get breach value and SLA_PIC from CouchDB channel_settings document
            $breach = null;
            $slaPic = null;
            try {
                $couchClient = new \PHPOnCouch\CouchClient(
                    config('database.connections.cdb_master.url'),
                    'channel_settings'
                );
                $doc = $couchClient->getDoc($channel);

                // Log the full document for debugging
                $this->logError($request, 'CouchDB document retrieved', [
                    'channel' => $channel,
                    'document' => json_encode($doc),
                ]);

                // Navigate to onboard_setting->SLA_CHANNEL
                if (isset($doc->onboard_setting) && isset($doc->onboard_setting->SLA_CHANNEL)) {
                    $breach = $doc->onboard_setting->SLA_CHANNEL;
                } elseif (isset($doc->SLA_CHANNEL)) {
                    $breach = $doc->SLA_CHANNEL;
                } elseif (isset($doc->onboard_setting)) {
                    $this->logError($request, 'CouchDB onboard_setting exists but SLA_CHANNEL not found', [
                        'channel' => $channel,
                        'onboard_setting' => json_encode($doc->onboard_setting),
                    ]);
                }

                // Navigate to onboard_setting->SLA_PIC
                if (isset($doc->onboard_setting) && isset($doc->onboard_setting->SLA_PIC)) {
                    $slaPic = $doc->onboard_setting->SLA_PIC;
                } elseif (isset($doc->SLA_PIC)) {
                    $slaPic = $doc->SLA_PIC;
                } elseif (isset($doc->onboard_setting)) {
                    $this->logError($request, 'CouchDB onboard_setting exists but SLA_PIC not found', [
                        'channel' => $channel,
                        'onboard_setting' => json_encode($doc->onboard_setting),
                    ]);
                }
            } catch (CouchNotFoundException $e) {
                $this->logError($request, 'CouchDB document not found', [
                    'channel' => $channel,
                    'exception' => $e->getMessage(),
                ]);

                return response()->json([
                    'code' => 404,
                    'message' => 'channel not found',
                ], 404);
            } catch (CouchException $e) {
                throw $e;
            }

            // Get reminders from MySQL channel_reminders table
            $reminderRecords = ChannelReminder::where('channel', $channel)
                ->where('status', 'active')
                ->orderByRaw("CASE WHEN type = 'manual' THEN 1 ELSE 0 END")
                ->orderBy('reminder_days', 'asc')
                ->get();

            $reminders = [];
            foreach ($reminderRecords as $record) {
                $reminders[] = [
                    'reminder_id' => $record->reminder_id,
                    'type' => $record->type,
                    'reminder_days' => $record->reminder_days,
                    'title' => $record->title,
                ];
            }

            $data = [
                'channel' => $channel,
                'breach' => $breach,
                'sla_pic' => $slaPic,
                'reminders' => $reminders,
            ];

            $this->logResponse('Get channel SLA new response.', $data);

            return response()->json($data);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching channel SLA', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching channel SLA.',
            ], 500);
        }
    }

    /**
     * Delete channel SLA configuration
     */
    public function delete(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Delete channel SLA configuration request.');

        try {
            $required = ['reminder_id', 'modify_by'];
            foreach ($required as $field) {
                if (! $request->has($field)) {
                    return response()->json([
                        'code' => 400,
                        'message' => "{$field} is required",
                    ], 400);
                }
            }

            $existingReminder = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $request->reminder_id)
                ->first();

            if (! $existingReminder) {
                return response()->json([
                    'code' => 404,
                    'message' => 'No records found to delete',
                ], 404);
            }

            if ($existingReminder->status === 'deleted') {
                return response()->json([
                    'code' => 400,
                    'message' => 'Channel already deleted',
                ], 400);
            }

            $affected = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $request->reminder_id)
                ->update([
                    'status' => 'deleted',
                    'modified_by' => $request->modify_by,
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                return response()->json([
                    'code' => 500,
                    'message' => 'Failed to delete channel SLA configuration',
                ], 500);
            }

            $response = [
                'code' => 200,
                'message' => 'Channel SLA configuration deleted successfully',
            ];

            $this->logResponse('Delete channel SLA configuration response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            $this->logError($request, 'Error deleting channel SLA configuration', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while deleting channel SLA configuration.',
            ], 500);
        }
    }

    /**
     * Get reminder email details
     */
    public function getReminderEmail(Request $request, $reminderId = null): JsonResponse
    {
        $this->logRequest($request, 'Get reminder email request.');

        try {
            if (! $reminderId) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Reminder not found',
                ], 404);
            }

            $reminder = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $reminderId)
                ->first();

            if (! $reminder) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Reminder not found',
                ], 404);
            }

            $data = [
                'reminder_id' => $reminder->reminder_id,
                'channel' => $reminder->channel,
                'type' => $reminder->type,
                'reminder_days' => $reminder->reminder_days,
                'title' => $reminder->title,
                'subject' => $reminder->subject,
                'body' => $reminder->body,
            ];

            $this->logResponse('Get reminder email response.', $data);

            return response()->json($data);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching reminder email', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching reminder email.',
            ], 500);
        }
    }
}
