<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\StoreInfo;
use Exception;

class StoreService
{
    public function getApplicationStoresInfoList(int $applicationsId): array
    {
        try {
            $application = Applications::with('storeInfos')
                ->where('deleted', '0')
                ->find($applicationsId);

            if (! $application || $application->storeInfos->isEmpty()) {
                return [];
            }

            // Map the raw data to the desired response format
            $formattedStoresInfo = $application->storeInfos->map(function ($store) {
                return [
                    'applications_id' => $store->applications_id,
                    'store_infos_id' => $store->store_infos_id,
                    'store_type' => $store->store_type,
                    'store_adrs_id' => $store->store_adrs_id,
                    'create_date' => $store->create_date,
                    'modify_date' => $store->modify_date,
                    'store_street_name' => $store->store_street_name,
                    'store_post_code' => $store->store_post_code,
                    'store_city' => $store->store_city,
                    'store_state' => $store->store_state,
                    'merchantID' => $store->merchantID,
                    'appcode' => $store->appcode,
                    'merchant_store_id' => $store->merchant_store_id,
                    'merchant_store_name' => $store->merchant_store_name,
                    'merchant_terminal_mid' => $store->merchant_terminal_mid,
                    'merchant_terminal_tid' => $store->merchant_terminal_tid,
                    'number_of_terminals' => $store->number_of_terminals,
                    'prefered_deployment_date' => $store->prefered_deployment_date,
                    'terminal_retrieval_date' => $store->terminal_retrieval_date,
                    'own_bank' => $store->own_bank,
                    'bank_id' => $store->bank_id,
                    'bank_accname' => $store->bank_accname,
                    'bank_accno' => $store->bank_accno,
                    'bank_acctype' => $store->bank_acctype,
                    'bank_status' => $store->bank_status,
                    'bank_history' => $store->bank_history,
                    'store_pic' => $store->store_pic,
                    'store_email' => $store->store_email,
                    'store_mobile' => $store->store_mobile,
                ];
            })->toArray();

            return $formattedStoresInfo;

        } catch (Exception $e) {
            throw new Exception('Failed to fetch store information: '.$e->getMessage(), 0, $e);
        }
    }

    public function updateApplicationStoresInfo($data)
    {
        // find the specific store info to update
        $storeInfo = StoreInfo::where('applications_id', $data->applications_id)
            ->where('deleted', '0')
            ->first();

        // update if found data
        if ($storeInfo) {
            $updatedArr = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            // Dynamically add fields from $data to $updatedArr
            foreach ($data->all() as $key => $value) {
                if (! in_array($key, ['applications_id', 'stores_infos_id'])) {
                    $updatedArr[$key] = $value;
                }
            }

            StoreInfo::where('applications_id', $data->applications_id)
                ->where('deleted', '0')
                ->update($updatedArr);

            return $data->applications_id;
        }

        return false;
    }
}
