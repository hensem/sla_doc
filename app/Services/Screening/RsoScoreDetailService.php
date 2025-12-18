<?php

namespace App\Services\Screening;

use App\Models\EForm\ApplicationRsoInfo;

/**
 * Service for handling RSO Score detail operations and calculations.
 */
class RsoScoreDetailService
{
    protected $rsoDataProcessor;

    public function __construct(RsoDataProcessorService $rsoDataProcessor)
    {
        $this->rsoDataProcessor = $rsoDataProcessor;
    }

    public function getRsoScoreDetail(int $applicationsId): array
    {
        $rsoRecords = ApplicationRsoInfo::where('applications_id', $applicationsId)
            ->orderBy('id', 'desc')
            ->get();

        if ($rsoRecords->isEmpty()) {
            return [
                'status' => 'Not Screened',
                'documents' => [],
            ];
        }

        $documents = [];
        foreach ($rsoRecords as $rsoRecord) {
            $documents[] = $this->rsoDataProcessor->buildDocument($rsoRecord);
        }

        return [
            'total_documents' => count($documents),
            'documents' => $documents,
        ];
    }

    public function calculateRsoScore(int $applicationsId, bool $rso): array
    {
        $rsoRecord = $this->fetchRsoRecord($applicationsId);

        return $this->rsoDataProcessor->calculateRsoScore($rso, $rsoRecord);
    }

    private function fetchRsoRecord(int $applicationsId): ?object
    {
        return ApplicationRsoInfo::select('document_id', 'postback_data')
            ->where('applications_id', $applicationsId)
            ->orderBy('create_date', 'desc')
            ->first();
    }
}
