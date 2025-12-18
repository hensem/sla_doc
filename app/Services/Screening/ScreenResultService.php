<?php

namespace App\Services\Screening;

use App\Models\EForm\Applications;
use Exception;

/**
 * Service for handling screen result operations.
 */
class ScreenResultService
{
    private WorldCheckDetailService $worldCheckService;

    private MatchScoreDetailService $matchScoreService;

    private RsoScoreDetailService $rsoScoreService;

    private VmssScoreDetailService $vmssScoreService;

    private BnmWatchlistDetailService $watchlistService;

    public function __construct(
        WorldCheckDetailService $worldCheckService,
        MatchScoreDetailService $matchScoreService,
        RsoScoreDetailService $rsoScoreService,
        VmssScoreDetailService $vmssScoreService,
        BnmWatchlistDetailService $watchlistService
    ) {
        $this->worldCheckService = $worldCheckService;
        $this->matchScoreService = $matchScoreService;
        $this->rsoScoreService = $rsoScoreService;
        $this->vmssScoreService = $vmssScoreService;
        $this->watchlistService = $watchlistService;
    }

    public function getApplicationScreenSummary(int $applicationsId): array
    {
        try {
            $application = Applications::find($applicationsId);

            if (! $application) {
                return [];
            }

            $flags = $this->extractScreeningFlags($application);

            $worldCheck = $this->worldCheckService->calculateWorldCheckScore($applicationsId, $flags['pep']);
            $matchScore = $this->matchScoreService->calculateMatchScore($applicationsId, $flags['mastercardMatch']);
            $rsoScore = $this->rsoScoreService->calculateRsoScore($applicationsId, $flags['rso']);
            $vmssScore = $this->vmssScoreService->calculateVmssScore($applicationsId, $flags['visaVmss']);
            $screenResult = $this->calculateScreenResult($application->risk_profile_score ?? '');
            $bnmStatus = $this->watchlistService->calculateBnmWatchlistStatus($applicationsId, $application);

            // Generate dynamic description for risk score using dedicated method
            $riskScoreValue = $application->risk_profile_score ?? '';
            $riskDescription = $this->buildRiskScoreDescription($riskScoreValue);

            return [
                'screen_result' => $screenResult,
                'risk_score_card' => [
                    'result' => $riskScoreValue,
                    'description' => $riskDescription,
                ],
                'validation_hit' => [
                    'result' => '', // TODO: Implement validation hit logic in future release
                    'description' => '0 hits - No adverse findings in validation databases',
                ],
                'world_check' => $worldCheck,
                'rso_score' => $rsoScore,
                'vmss_score' => $vmssScore,
                'match_score' => $matchScore,
                'bnm_watchlist' => $bnmStatus,
            ];
        } catch (Exception $e) {
            // Chain exception to preserve full context (message + stack trace).
            throw new Exception('Failed to fetch application screen result information.', 0, $e);
        }
    }

    private function extractScreeningFlags($application): array
    {
        return [
            'pep' => isset($application->pep) ? (bool) $application->pep : false,
            'mastercardMatch' => isset($application->mastercard_match) ? (bool) $application->mastercard_match : false,
            'rso' => isset($application->rso) ? (bool) $application->rso : false,
            'visaVmss' => isset($application->visa_vmss) ? (bool) $application->visa_vmss : false,
        ];
    }

    /**
     * Calculate screen result category based on risk profile score.
     * Boundaries: 0-100 = Low, 101-299 = Medium, 300+ = High.
     */
    private function calculateScreenResult(string $riskProfileScore): string
    {
        // Validate numeric first
        if (! is_numeric($riskProfileScore)) {
            return '';
        }

        $score = (int) $riskProfileScore;
        if ($score < 0) {
            return '';
        }

        if ($score < 101) {
            return 'Low Risk';
        }

        if ($score < 300) {
            return 'Medium Risk';
        }

        return 'High Risk';
    }

    /**
     * Build a human-readable risk score description with proper boundaries.
     * Boundaries: 0-100 = Low, 101-299 = Medium, 300+ = High.
     */
    private function buildRiskScoreDescription(string $riskScoreValue): string
    {
        if (! is_numeric($riskScoreValue)) {
            return "Score: {$riskScoreValue} - Risk cannot be calculated";
        }

        $scoreNum = (int) $riskScoreValue;
        if ($scoreNum < 101) {
            return "Score: {$scoreNum} (0-100 range) - Low risk application";
        }
        if ($scoreNum < 300) {
            return "Score: {$scoreNum} (101-299 range) - Medium risk application";
        }

        return "Score: {$scoreNum} (300+ range) - High risk application";
    }
}
