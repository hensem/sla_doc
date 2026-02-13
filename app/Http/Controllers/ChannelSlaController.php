<?php

namespace App\Http\Controllers;

use App\Facades\CouchDb;
use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Http\Requests\ChannelSla\CreateChannelSlaRequest;
use App\Http\Requests\ChannelSla\DeleteChannelSlaRequest;
use App\Http\Requests\ChannelSla\GetChannelRequest;
use App\Http\Requests\ChannelSla\GetChannelSlaDetailRequest;
use App\Http\Requests\ChannelSla\GetChannelSlaRequest;
use App\Http\Requests\ChannelSla\UpdateChannelSlaRequest;
use App\Models\EForm\ChannelReminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use PHPOnCouch\Exceptions\CouchException;
use PHPOnCouch\Exceptions\CouchNotFoundException;
use stdClass;

/**
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class ChannelSlaController extends ApplicationBaseController
{
    /**
     * Update channel SLA configuration
     */
    public function create(CreateChannelSlaRequest $request): JsonResponse
    {
        $this->logRequest($request, 'Create channel SLA configuration request.');

        try {
            $modifierEmail = $this->currentUserEmail($request);
            $validated = $request->validated();
            $channelId = (string) $validated['channel'];

            // Validate channel exists in CouchDB with onboard_type = manual
            try {
                $doc = CouchDb::connection('cdb_master')->getDoc($channelId, 'channel_settings');
                if (empty($doc)) {
                    return $this->errorResponse('channel not found in CouchDB', 400);
                }

                $onboardType = data_get($doc, 'onboard_setting.onboard_type');
                if ($onboardType !== 'manual') {
                    return $this->errorResponse('channel must have onboard_type = manual', 400);
                }
            } catch (\Exception $e) {
                // Let outer handler return 500 for real CouchDB failures.
                throw $e;
            }

            $reminderDays = (int) $validated['reminder_days'];

            $channelCode = $channelId;

            $newReminderId = \DB::connection('rds_eform')->transaction(function () use ($validated, $channelCode, $modifierEmail, $reminderDays) {
                if ($validated['type'] === 'manual') {
                    $hasActiveManual = \DB::connection('rds_eform')
                        ->table('channel_reminders')
                        ->where('channel', $channelCode)
                        ->where('type', 'manual')
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->exists();

                    if ($hasActiveManual) {
                        throw new \RuntimeException('manual_reminder_exists');
                    }
                }

                return \DB::connection('rds_eform')
                    ->table('channel_reminders')
                    ->insertGetId([
                        'channel' => $channelCode,
                        'type' => $validated['type'],
                        'reminder_days' => $reminderDays,
                        'status' => 'active',
                        'title' => $validated['title'],
                        'subject' => $validated['subject'],
                        'body' => $validated['body'],
                        'modified_by' => $modifierEmail,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], 'reminder_id');
            });

            $response = $this->formatResponseBody([
                'reminder_id' => $newReminderId,
            ]);

            $this->logResponse('Create channel SLA configuration response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            if ($e instanceof \RuntimeException && $e->getMessage() === 'manual_reminder_exists') {
                return $this->errorResponse('only 1 reminder of type manual is allow for each channel', 400);
            }

            $this->logError($request, 'Error creating channel SLA configuration', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->errorResponse('An error occurred while creating channel SLA configuration.', 500);
        }
    }

    /**
     * Update channel SLA configuration
     */
    public function update(UpdateChannelSlaRequest $request): JsonResponse
    {
        $this->logRequest($request, 'Update channel SLA configuration request.');
        $channelForError = null;

        try {
            $modifierEmail = $this->currentUserEmail($request);
            $validated = $request->validated();
            $reminderId = (int) $validated['reminder_id'];
            $reminder = $this->getReminderById($reminderId);
            if (! $reminder) {
                return $this->errorResponse('Reminder not found', 404);
            }
            $channelForError = (string) $reminder->channel;

            \DB::connection('rds_eform')->transaction(function () use ($validated, $reminder, $reminderId, $modifierEmail) {
                if (($validated['type'] ?? null) === 'manual') {
                    $hasActiveManual = \DB::connection('rds_eform')
                        ->table('channel_reminders')
                        ->where('channel', $reminder->channel)
                        ->where('type', 'manual')
                        ->where('status', 'active')
                        ->where('reminder_id', '!=', $reminderId)
                        ->lockForUpdate()
                        ->exists();

                    if ($hasActiveManual) {
                        throw new \RuntimeException('manual_reminder_exists');
                    }
                }

                $this->updateReminderRecord($reminderId, $validated, $modifierEmail);
            });

            $response = $this->formatResponseBody([
                'reminder_id' => $reminderId,
            ]);

            $this->logResponse('Update channel SLA configuration response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            if ($e instanceof \RuntimeException && $e->getMessage() === 'manual_reminder_exists') {
                $channel = $channelForError ?? 'unknown';

                return $this->errorResponse("Manual reminder for channel {$channel} already exists", 400);
            }

            $this->logError($request, 'Error updating channel SLA configuration', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->errorResponse('An error occurred while updating channel SLA configuration.', 500);
        }
    }

    /**
     * Get channels either by onboard type or from submission channels list
     */
    public function getChannel(GetChannelRequest $request): JsonResponse
    {
        $this->logRequest($request, 'Get channel list request.');

        try {
            $parameter = (string) $request->validated('onboard_type');

            $docs = CouchDb::connection('cdb_master')->find(
                ['onboard_setting.onboard_type' => $parameter],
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
                    'title' => $doc['name'] ?? $channelId,
                ];
            }

            usort($result, fn ($leftItem, $rightItem) => strcmp((string) $leftItem['title'], (string) $rightItem['title']));

            $response = $this->formatResponseBody($result);
            $this->logResponse('Get channels by onboard type response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching channel list', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->errorResponse('An error occurred while fetching channels.', 500);
        }
    }

    /**
     * Get channel SLA configuration from CouchDB and MySQL
     *
     * @param  Request  $request
     *
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     */
    public function getChannelSla(GetChannelSlaRequest $request): JsonResponse
    {
        $this->logRequest($request, 'Get channel SLA new request.');

        try {
            $channel = (string) $request->validated('channel');

            // Get breach value and SLA_PIC from CouchDB channel_settings document
            $breach = null;
            $slaPic = null;
            try {
                $doc = CouchDb::connection('cdb_master')->getDoc($channel, 'channel_settings');

                $breach = data_get($doc, 'onboard_setting.SLA_CHANNEL', data_get($doc, 'SLA_CHANNEL'));
                $slaPic = data_get($doc, 'onboard_setting.SLA_PIC', data_get($doc, 'SLA_PIC'));
            } catch (CouchNotFoundException $e) {
                $this->logError($request, 'CouchDB document not found', [
                    'channel' => $channel,
                    'exception' => $e->getMessage(),
                ]);

                return $this->errorResponse('channel not found', 404);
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
                'channel_sla' => $breach,
                'sla_pic' => $slaPic,
                'reminders' => $reminders,
            ];

            $response = $this->formatResponseBody($data);
            $this->logResponse('Get channel SLA new response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching channel SLA', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->errorResponse('An error occurred while fetching channel SLA.', 500);
        }
    }

    /**
     * Delete channel SLA configuration
     */
    public function delete(DeleteChannelSlaRequest $request): JsonResponse
    {
        $this->logRequest($request, 'Delete channel SLA configuration request.');

        try {
            $modifierEmail = $this->currentUserEmail($request);
            $reminderId = (int) $request->validated('reminder_id');

            $existingReminder = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $reminderId)
                ->first();

            if (! $existingReminder) {
                return $this->errorResponse('No records found to delete', 404);
            }

            if ($existingReminder->status === 'deleted') {
                return $this->errorResponse('Channel already deleted', 400);
            }

            $affected = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $reminderId)
                ->update([
                    'status' => 'deleted',
                    'modified_by' => $modifierEmail,
                    'updated_at' => now(),
                ]);

            if ($affected === 0) {
                return $this->errorResponse('Failed to delete channel SLA configuration', 500);
            }

            $response = [
                'data' => [
                    'code' => 'SUCCESS',
                    'message' => 'Success.',
                    'body' => [
                        'reminder_id' => $reminderId,
                    ],
                ],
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

            return $this->errorResponse('An error occurred while deleting channel SLA configuration.', 500);
        }
    }

    /**
     * Get reminder email details
     */
    public function getReminderEmail(GetChannelSlaDetailRequest $request): JsonResponse
    {
        $this->logRequest($request, 'Get reminder email request.');

        try {
            $reminderId = (int) $request->validated('reminder_id');

            $reminder = \DB::connection('rds_eform')
                ->table('channel_reminders')
                ->where('reminder_id', $reminderId)
                ->first();

            if (! $reminder) {
                return $this->errorResponse('Reminder not found', 404);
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

            $response = $this->formatResponseBody($data);
            $this->logResponse('Get reminder email response.', $response);

            return response()->json($response);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching reminder email', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return $this->errorResponse('An error occurred while fetching reminder email.', 500);
        }
    }

    private function formatResponseBody($body = null, string $message = 'Success.', string $code = 'SUCCESS'): array
    {
        return [
            'data' => [
                'code' => $code,
                'message' => $message,
                'body' => $body ?? new stdClass,
            ],
        ];
    }

    private function errorResponse(string $message, int $statusCode = 400, $body = null): JsonResponse
    {
        return response()->json($this->formatResponseBody($body, $message, 'ERROR'), $statusCode);
    }

    private function currentUserEmail(Request $request): string
    {
        return (string) ($request->user()?->email ?? auth()->user()?->email ?? 'system');
    }

    private function getReminderById(int $reminderId): ?object
    {
        return \DB::connection('rds_eform')
            ->table('channel_reminders')
            ->where('reminder_id', $reminderId)
            ->first();
    }

    private function hasExistingManualReminder(array $validated, string $channel, int $reminderId): bool
    {
        if (($validated['type'] ?? null) !== 'manual') {
            return false;
        }

        return \DB::connection('rds_eform')
            ->table('channel_reminders')
            ->where('channel', $channel)
            ->where('type', 'manual')
            ->where('status', 'active')
            ->where('reminder_id', '!=', $reminderId)
            ->exists();
    }

    private function updateReminderRecord(int $reminderId, array $validated, string $modifierEmail): void
    {
        $reminderDays = $validated['type'] === 'manual' ? 0 : (int) $validated['reminder_days'];

        \DB::connection('rds_eform')
            ->table('channel_reminders')
            ->where('reminder_id', $reminderId)
            ->update([
                'type' => $validated['type'],
                'reminder_days' => $reminderDays,
                'title' => $validated['title'],
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'modified_by' => $modifierEmail,
                'status' => 'active',
                'updated_at' => now(),
            ]);
    }
}
