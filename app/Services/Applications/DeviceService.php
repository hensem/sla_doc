<?php

namespace App\Services\Applications;

use App\Models\EForm\DeviceInfo;
use App\Models\EForm\StoreInfo;
use Exception;

class DeviceService
{
    public function getApplicationDeviceInfo(int $applicationsId): array
    {
        try {
            $deviceInfos = DeviceInfo::join('store_infos', 'device_infos.store_infos_id', '=', 'store_infos.store_infos_id')
                ->where('device_infos.deleted', '0')
                ->where('store_infos.deleted', '0')
                ->where('store_infos.applications_id', $applicationsId)
                ->select('device_infos.*', 'store_infos.applications_id', 'store_infos.merchant_store_id', 'store_infos.merchant_store_name', 'store_infos.appcode', 'store_infos.merchant_terminal_mid', 'store_infos.merchant_terminal_tid', 'store_infos.merchantID')
                ->get();

            return $deviceInfos->map(function ($device) {
                return [
                    'applications_id' => $device->applications_id,
                    'device_infos_id' => $device->device_infos_id,
                    'store_infos_id' => $device->store_infos_id,
                    'merchant_store_id' => $device->merchant_store_id,
                    'merchant_store_name' => $device->merchant_store_name,
                    'appcode' => $device->appcode,
                    'merchant_terminal_mid' => $device->merchant_terminal_mid,
                    'merchant_terminal_tid' => $device->merchant_terminal_tid,
                    'merchantID' => $device->merchantID,
                ];
            })->toArray();

        } catch (Exception $e) {
            throw new Exception('Failed to fetch device information: '.$e->getMessage(), 0, $e);
        }
    }

    public function updateApplicationDeviceInfo($data)
    {
        // Fields that belong to StoreInfo
        $storeInfoFields = [
            'merchant_store_id',
            'merchant_store_name',
            'appcode',
            'merchantID',
            'merchant_terminal_mid',
            'merchant_terminal_tid',
        ];

        $deviceInfoUpdateArr = [];
        $storeInfoUpdateArr = [];

        // Separate data for DeviceInfo and StoreInfo
        foreach ($data->all() as $key => $value) {
            $trimmedKey = trim($key);

            if (in_array($trimmedKey, ['applications_id', 'device_infos_id', 'store_infos_id'])) {
                continue;
            }

            if (in_array($trimmedKey, $storeInfoFields)) {
                $storeInfoUpdateArr[$trimmedKey] = $value;

                continue;
            }

            $deviceInfoUpdateArr[$trimmedKey] = $value;
        }

        // Find the specific device info to update
        $deviceInfo = DeviceInfo::where('device_infos_id', $data->device_infos_id)
            ->where('deleted', '0')
            ->whereHas('storeInfo', function ($query) use ($data) {
                $query->where('applications_id', $data->applications_id)
                    ->where('deleted', '0');
            })
            ->first();

        if (! $deviceInfo) {
            return false;
        }

        // Update DeviceInfo
        if (count($deviceInfoUpdateArr) > 0) {
            DeviceInfo::where('device_infos_id', $data->device_infos_id)
                ->where('deleted', '0')
                ->update($deviceInfoUpdateArr);
        }

        // Update StoreInfo associated with the device
        if (count($storeInfoUpdateArr) > 0) {
            StoreInfo::where('store_infos_id', $deviceInfo->store_infos_id)
                ->where('applications_id', $data->applications_id)
                ->where('deleted', '0')
                ->update($storeInfoUpdateArr);
        }

        return $data->applications_id;
    }
}
