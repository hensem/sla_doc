<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Models\EForm\Channel;
use App\Models\EForm\ChannelReminder;
use App\Services\CouchDBService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPOnCouch\CouchException;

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
                $data[$reminder->type.'_timeline'] = $reminder->timeline_days;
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
            $required = ['channel', 'type', 'timeline', 'title', 'subject', 'body', 'last_modified_by'];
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

            $timelineDays = $request->type === 'manual' ? 0 : $request->timeline;

            $existing = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('channel', $request->channel)
                ->where('type', $request->type)
                ->where('timeline_days', $timelineDays)
                ->first();

            $data = [
                'channel' => $request->channel,
                'type' => $request->type,
                'timeline_days' => $timelineDays,
                'title' => $request->title,
                'subject' => $request->subject,
                'body' => $request->body,
                'last_modified_by' => $request->last_modified_by,
                'status' => 'active',
                'updated_at' => now(),
            ];

            if ($existing) {
                \DB::connection('rds_eform')
                    ->table('channel_reminders')
                    ->where('channel', $request->channel)
                    ->where('type', $request->type)
                    ->where('timeline_days', $timelineDays)
                    ->update($data);
                $message = 'Channel SLA configuration updated successfully';
            } else {
                $data['created_at'] = now();
                \DB::connection('rds_eform')
                    ->table('channel_reminders')
                    ->insert($data);
                $message = 'Channel SLA configuration created successfully';
            }

            $response = [
                'code' => 200,
                'message' => $message,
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
     * Get distinct channels from submissions
     */
    public function getChannel(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Get distinct channels from submissions request.');

        try {
            $channels = \DB::connection('rds_eform')
                ->table('channel_application_submission')
                ->select('channel')
                ->distinct()
                ->orderBy('channel')
                ->pluck('channel');

            $this->logResponse('Get distinct channels response.', $channels->toArray());

            return response()->json($channels);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching distinct channels', [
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
    public function getChannelSla(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Get channel SLA new request.');

        try {
            // Validate channel parameter is present
            $channel = $request->input('channel');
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
            } catch (CouchException $e) {
                $this->logError($request, 'CouchDB document not found', [
                    'channel' => $channel,
                    'exception' => $e->getMessage(),
                ]);
            }

            // Get reminders from MySQL channel_reminders table
            $reminders = [];
            $reminderRecords = ChannelReminder::where('channel', $channel)
                ->where('status', 'active')
                ->get();

            foreach ($reminderRecords as $record) {
                $reminders[] = [
                    'type' => $record->type,
                    'timeline_days' => $record->timeline_days,
                    'title' => $record->title,
                    'subject' => $record->subject,
                    'body' => $record->body ?? '',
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
            $required = ['channel', 'type', 'timeline', 'last_modified_by'];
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

            $timelineDays = $request->type === 'manual' ? 0 : $request->timeline;

            $affected = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('channel', $request->channel)
                ->where('type', $request->type)
                ->where('timeline_days', $timelineDays)
                ->update([
                    'status' => 'deleted',
                    'last_modified_by' => $request->last_modified_by,
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                return response()->json([
                    'code' => 404,
                    'message' => 'No records found to delete',
                ], 404);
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
}
