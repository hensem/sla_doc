<?php

namespace App\Services\Screening;

use App\Models\EForm\Applications;
use App\Models\EForm\ApplicationVisaVmssInfo;

/**
 * Service for handling VMSS Score detail operations and calculations.
 */
class VmssScoreDetailService
{
    protected $vmssDataProcessor;

    public function __construct(VmssDataProcessorService $vmssDataProcessor)
    {
        $this->vmssDataProcessor = $vmssDataProcessor;
    }

    public function getVmssScoreDetail(int $applicationsId, ?string $vmssRefId = null): array
    {
        // Check if VMSS screening is enabled for this application
        $application = Applications::find($applicationsId);

        if (! $application || empty($application->visa_vmss)) {
            return [
                'status' => 'Not Screened',
            ];
        }

        // Query VMSS record, filter by request_id if provided (LIMIT 1 per legacy code)
        $visaVmssRecords = ApplicationVisaVmssInfo::where('applications_id', $applicationsId)
            ->when(! empty($vmssRefId), function ($query) use ($vmssRefId) {
                return $query->where('request_id', $vmssRefId);
            })
            ->orderBy('create_date', 'desc')
            ->first();

        if (! $visaVmssRecords) {
            return [
                'status' => 'Not Screened',
            ];
        }

        return $this->vmssDataProcessor->buildVmssDetail($visaVmssRecords);
    }

    public function calculateVmssScore(int $applicationsId, bool $visaVmss): array
    {
        $visaVmssRecord = ApplicationVisaVmssInfo::where('applications_id', $applicationsId)
            ->orderBy('create_date', 'desc')
            ->first();

        return $this->vmssDataProcessor->calculateVmssScore($visaVmss, $visaVmssRecord);
    }

    public function getVmssRefIdOptions(int $applicationsId): array
    {
        // Query VMSS screening request ref ID list similar to func_vmss_result.inc
        $resultHistory = ApplicationVisaVmssInfo::where('applications_id', $applicationsId)
            ->whereNotNull('request_id')
            ->where('request_id', '!=', '')
            ->orderBy('id', 'desc')
            ->get(['request_id', 'matched_total'])
            ->map(function ($record) {
                return [
                    'refId' => $record->request_id,
                    'totalMatched' => $record->matched_total,
                ];
            })
            ->toArray();

        if (empty($resultHistory)) {
            return [];
        }

        $latestRequestRefID = $resultHistory[0]['refId'];

        return array_map(function ($result) use ($latestRequestRefID) {
            $requestRefID = $result['refId'];
            $latestText = ($requestRefID === $latestRequestRefID) ? ' (latest)' : '';
            $possibleHits = ! empty($result['totalMatched']) ? (' - '.$result['totalMatched'].' possible hit(s)') : '';

            return [
                'value' => $requestRefID,
                'label' => "{$requestRefID}{$latestText}{$possibleHits}",
                'isLatest' => $requestRefID === $latestRequestRefID,
                'totalMatched' => $result['totalMatched'] ?? 0,
            ];
        }, $resultHistory);
    }
}
