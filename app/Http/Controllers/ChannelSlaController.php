<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Models\EForm\Channel;
use App\Models\EForm\ChannelReminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

            $reminders = ChannelReminder::where('channel_id', $channelRecord->channel_id)->get();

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
            // Validate channel_id or channel is present
            if (! $request->has('channel_id') && ! $request->has('channel')) {
                return response()->json([
                    'code' => 400,
                    'message' => 'Either channel_id or channel is required',
                ], 400);
            }

            // Get channel record
            if ($request->has('channel_id')) {
                $channel = Channel::where('channel_id', $request->channel_id)->first();
            } else {
                $channel = Channel::where('code', $request->channel)->first();
            }

            if (! $channel) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Channel not found',
                ], 404);
            }

            // Check at least one update parameter is present
            $updateFields = ['breach', 'first_timeline', 'first_subject', 'first_body',
                'second_timeline', 'second_subject', 'second_body',
                'third_timeline', 'third_subject', 'third_body',
                'final_timeline', 'final_subject', 'final_body',
                'urgent_subject', 'urgent_body'];

            if (! $request->hasAny($updateFields)) {
                return response()->json([
                    'code' => 400,
                    'message' => 'At least one field to update is required',
                ], 400);
            }

            // Update channel breach days
            if ($request->has('breach')) {
                $channel->breached_days = $request->breach;
                $channel->save();
            }

            // Update reminders
            $reminderTypes = ['first', 'second', 'third', 'final', 'urgent'];

            foreach ($reminderTypes as $type) {
                $timelineKey = $type.'_timeline';
                $subjectKey = $type.'_subject';
                $bodyKey = $type.'_body';

                if ($request->has($timelineKey) || $request->has($subjectKey) || $request->has($bodyKey)) {
                    $reminder = ChannelReminder::where('channel_id', $channel->channel_id)
                        ->where('type', $type)
                        ->first();

                    if (! $reminder) {
                        $reminder = new ChannelReminder;
                        $reminder->channel_id = $channel->channel_id;
                        $reminder->type = $type;
                    }

                    if ($request->has($timelineKey)) {
                        $reminder->timeline_days = $request->input($timelineKey);
                    }

                    if ($request->has($subjectKey)) {
                        $reminder->subject = $request->input($subjectKey);
                    }

                    if ($request->has($bodyKey)) {
                        $reminder->body = $request->input($bodyKey);
                    }

                    $reminder->save();
                }
            }

            $data = [
                'code' => 200,
                'message' => 'Channel SLA configuration updated successfully',
                'channel_id' => $channel->channel_id,
            ];

            $this->logResponse('Update channel SLA configuration response.', $data);

            return response()->json($data);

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
}
