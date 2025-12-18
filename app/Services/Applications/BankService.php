<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\BankInfos;
use App\Services\CouchDBService;
use Exception;

class BankService
{
    public function getApplicationBankInfo(int $applicationsId): array
    {
        try {
            $application = Applications::with(['bankInfos'])
                ->where('deleted', '0')
                ->find($applicationsId);

            if (! $application || ! $application->bankInfos) {
                return [];
            }

            $bankInfo = $application->bankInfos;

            // Get bank title from CouchDB
            $couchService = app(CouchDBService::class);
            $bankData = $couchService->getBanks($bankInfo->banks_id);

            $bankTitle = $bankData ? $bankData->title ?? null : null;

            return [
                'applications_id' => $application->applications_id,
                'bank_infos_id' => $bankInfo->bank_infos_id,
                'bank_infos_acctype' => $bankInfo->bank_infos_acctype,
                'bank_infos_accno' => $bankInfo->bank_infos_accno,
                'bank_infos_accname' => $bankInfo->bank_infos_accname,
                'settlement_currency' => $application->settlement_currency,
                'settlement_fee' => $application->settlement_fee,
                'bank_infos_status' => $bankInfo->bank_infos_status,
                'bank_infos_history' => $bankInfo->bank_infos_history,
                'banks_title' => $bankTitle,
                'banks_id' => $bankInfo->banks_id,
            ];
        } catch (Exception $e) {
            throw new Exception('Failed to fetch bank information: '.$e->getMessage(), 0, $e);
        }
    }

    public function updateApplicationBankInfo($data)
    {
        // find the specific bank info to update
        $query = BankInfos::where('applications_id', $data->applications_id);
        if ($data->has('bank_infos_id') && $data->bank_infos_id) {
            $query->where('bank_infos_id', $data->bank_infos_id);
        }
        $bankInfo = $query->first();

        // update if found data
        if ($bankInfo) {
            $bankData = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            $appData = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            // Dynamically add fields from $data to appropriate arrays
            foreach ($data->validated() as $key => $value) {
                if ($key !== 'applications_id') {
                    if (in_array($key, ['settlement_currency', 'settlement_fee'])) {
                        $appData[$key] = $value;
                    }
                    if (! in_array($key, ['settlement_currency', 'settlement_fee'])) {
                        $bankData[$key] = $value;
                    }
                }
            }

            // Update applications table with settlement fields
            if (isset($appData['settlement_currency']) || isset($appData['settlement_fee'])) {
                Applications::where('applications_id', $data->applications_id)->update($appData);
            }

            // Update bank_infos table with remaining fields
            BankInfos::where('bank_infos_id', $bankInfo->bank_infos_id)->update($bankData);

            return $data->applications_id;
        }

        return false;
    }
}
