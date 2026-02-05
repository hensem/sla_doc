<?php

namespace App\Http\Controllers;

use App\Http\Controllers\BaseControllers\ApplicationBaseController;
use App\Models\EForm\ChannelApplicationSubmission;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DashboardController extends ApplicationBaseController
{
    /**
     * Get dashboard summary data
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function dashboardSummary(Request $request): JsonResponse
    {
        $this->logRequest($request, 'Dashboard summary request.');
        
        try {
            $request->validate([
                'start_date' => 'required|date|date_format:Y-m-d',
                'end_date' => 'required|date|date_format:Y-m-d|after_or_equal:start_date'
            ]);

            $startDate = Carbon::createFromFormat('Y-m-d', $request->start_date)->startOfDay();
            $endDate = Carbon::createFromFormat('Y-m-d', $request->end_date)->endOfDay();

            // Load SLA breach configuration
            $slaBreachedConfig = include storage_path('app/sla_breached.php');

            // Get submissions within date range
            $submissions = ChannelApplicationSubmission::whereBetween('submission_date', [$startDate, $endDate])->get();

            $totalSubmission = $submissions->count();
            $completed = $submissions->where('submission_status', 'REPLIED')->count();
            $pendingResponse = $totalSubmission - $completed;

            // Calculate SLA breaches and average response time
            $slaBreaches = 0;
            $totalSla = 0;
            $slaCount = 0;

            foreach ($submissions as $submission) {
                // Calculate SLA
                if ($submission->last_reply_date) {
                    $sla = floor($submission->submission_date->diffInDays($submission->last_reply_date, false));
                } else {
                    $sla = floor($submission->submission_date->diffInDays(Carbon::now(), false));
                }

                $totalSla += $sla;
                $slaCount++;

                // Check if SLA is breached
                $channel = $submission->channel;
                if (isset($slaBreachedConfig[$channel]) && $sla > $slaBreachedConfig[$channel]) {
                    $slaBreaches++;
                }
            }

            $avgResponseTime = $slaCount > 0 ? round($totalSla / $slaCount, 1) : 0;
            $breachRate = $totalSubmission > 0 ? round(($slaBreaches / $totalSubmission) * 100, 1) : 0;

            $data = [
                'submissionSummary' => [
                    'totalSubmission' => $totalSubmission,
                    'completed' => $completed,
                    'pendingResponse' => $pendingResponse,
                    'slaBreaches' => $slaBreaches
                ],
                'overallMetrics' => [
                    'breachRateAllChannels' => $breachRate,
                    'avgResponseTimeAllChannels' => $avgResponseTime,
                    'avgResponseTimeUnit' => 'days'
                ]
            ];

            $this->logResponse('Dashboard summary response.', $data);
            return response()->json($data);

        } catch (\Exception $e) {
            $this->logError($request, 'Error fetching dashboard summary', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'code' => 500,
                'message' => 'An error occurred while fetching dashboard summary.',
            ], 500);
        }
    }
}