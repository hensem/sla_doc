<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Models\EForm\Channel;
use App\Models\EForm\ChannelReminder;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ChannelSlaController extends ApplicationBaseController
{
    /**
     * Get channel SLA configuration
     *
     * @param Request $request
     * @param string $channel
     * @return JsonResponse
     */
    public function show(Request $request, string $channel): JsonResponse
    {
        $this->logRequest($request, 'Get channel SLA configuration request.');
        
        try {
            $channelRecord = Channel::where('code', $channel)->first();
            
            if (!$channelRecord) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Channel not found'
                ], 404);
            }

            $reminders = ChannelReminder::where('channel_id', $channelRecord->channel_id)->get();
            
            $data = [
                'channel' => $channelRecord->code,
                'channel_id' => $channelRecord->channel_id,
                'breach' => $channelRecord->breached_days
            ];

            // Add reminder data for each type
            foreach ($reminders as $reminder) {
                $bodyContent = '';
                if ($reminder->body_path && file_exists(storage_path($reminder->body_path))) {
                    $bodyContent = file_get_contents(storage_path($reminder->body_path));
                }
                
                $data[$reminder->type . '_timeline'] = $reminder->timeline_days;
                $data[$reminder->type . '_subject'] = $reminder->subject;
                $data[$reminder->type . '_body'] = $bodyContent;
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
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function update(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Update channel SLA configuration request.');
        
        try {
            $request->validate([
                'channel_id' => 'required|integer',
                'breach' => 'required|integer'
            ]);

            $channel = Channel::where('channel_id', $request->channel_id)->first();
            
            if (!$channel) {
                return response()->json([
                    'code' => 404,
                    'message' => 'Channel not found'
                ], 404);
            }

            // Update channel breach days
            $channel->breached_days = $request->breach;
            $channel->save();

            // Update reminders
            $reminderTypes = ['first', 'second', 'third', 'fourth', 'fifth', 'urgent'];
            
            foreach ($reminderTypes as $type) {
                $timelineKey = $type . '_timeline';
                $subjectKey = $type . '_subject';
                $bodyKey = $type . '_body';
                
                if ($request->has($timelineKey) || $request->has($subjectKey) || $request->has($bodyKey)) {
                    $reminder = ChannelReminder::where('channel_id', $request->channel_id)
                        ->where('type', $type)
                        ->first();
                    
                    if (!$reminder) {
                        $reminder = new ChannelReminder();
                        $reminder->channel_id = $request->channel_id;
                        $reminder->type = $type;
                    }
                    
                    if ($request->has($timelineKey)) {
                        $reminder->timeline_days = $request->input($timelineKey);
                    }
                    
                    if ($request->has($subjectKey)) {
                        $reminder->subject = $request->input($subjectKey);
                    }
                    
                    if ($request->has($bodyKey)) {
                        // Create body file path if not exists
                        if (!$reminder->body_path) {
                            $reminder->body_path = "email_template/channel_{$request->channel_id}_{$type}_body.txt";
                        }
                        
                        // Update body file content
                        $bodyPath = storage_path($reminder->body_path);
                        $bodyDir = dirname($bodyPath);
                        if (!is_dir($bodyDir)) {
                            mkdir($bodyDir, 0755, true);
                        }
                        file_put_contents($bodyPath, $request->input($bodyKey));
                    }
                    
                    $reminder->save();
                }
            }

            $data = [
                'code' => 200,
                'message' => 'Channel SLA configuration updated successfully',
                'channel_id' => $request->channel_id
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
     *
     * @param Request $request
     * @return JsonResponse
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
}