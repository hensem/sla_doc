<?php

namespace App\Services\Screening;

use App\Models\EForm\ApplicationMatchInfo;
use App\Models\EForm\Applications;
use App\Models\EForm\DirectorInfo;

/**
 * Service for handling Match Score detail operations and calculations.
 */
class MatchScoreDetailService
{
    protected $matchDataProcessor;

    public function __construct(MatchDataProcessorService $matchDataProcessor)
    {
        $this->matchDataProcessor = $matchDataProcessor;
    }

    public function getMatchScoreDetail(int $applicationsId, int $page = 1): array
    {
        // Check if MATCH screening is enabled for this application
        $application = Applications::find($applicationsId);

        if (! $application || empty($application->mastercard_match)) {
            return [
                'status' => 'Not Screened',
            ];
        }

        // Fetch match data
        $matchRow = ApplicationMatchInfo::select('name', 'matched', 'matched_data', 'create_date')
            ->where('applications_id', $applicationsId)
            ->orderBy('create_date', 'desc')
            ->first();

        if (! $matchRow) {
            return [
                'status' => 'Not Screened',
            ];
        }

        $matchData = json_decode($matchRow->matched_data ?? '{}');
        if (json_last_error() !== JSON_ERROR_NONE) {
            $matchData = (object) [];
        }
        [$terminatedMerchants, $refId] = $this->matchDataProcessor->extractMerchants($matchData);
        $totalHits = count($terminatedMerchants);

        // Fetch directors
        $directorRows = DirectorInfo::select('director_infos_name AS Name', 'director_infos_nric AS SSN')
            ->where('applications_id', $applicationsId)
            ->get()
            ->map(fn ($row) => (object) $row->toArray())
            ->toArray();

        // Process merchant for the requested page
        $merchants = $this->matchDataProcessor->processMerchant($terminatedMerchants, $page, $totalHits, $refId, $directorRows);

        return [
            'status' => 'Screened',
            'name' => $matchRow->name,
            'matched' => $matchRow->matched,
            'total_hits' => $totalHits,
            'data' => $matchData,
            'create_date' => $matchRow->create_date,
            'merchants' => $merchants,
        ];
    }

    public function calculateMatchScore(int $applicationsId, bool $mastercardMatch): array
    {
        if (! $mastercardMatch) {
            return [
                'result' => 'Not Screened',
                'description' => 'MasterCard MATCH screening not enabled',
            ];
        }

        $matchRow = ApplicationMatchInfo::select('name', 'matched', 'matched_data')
            ->where('applications_id', $applicationsId)
            ->orderBy('create_date', 'desc')
            ->first();

        if (! $matchRow) {
            return [
                'result' => 'Not Screened',
                'description' => 'No MATCH screening data found',
            ];
        }

        return $this->matchDataProcessor->calculateMatchScore($matchRow->matched_data ?? '');
    }
}
