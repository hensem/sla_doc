<?php

namespace App\Services\Applications;

use App\Facades\CouchDb;
use App\Services\LogService;
use Illuminate\Support\Facades\Cache;

class ChannelSettingsService
{
    /**
     * Get channel settings from CouchDB service with error handling
     */
    public function getSettings(): array
    {
        return Cache::remember('channel_settings_list', now()->addDay(), function () {

            try {
                $rows = CouchDb::connection('cdb_master')->view('all', 'list', 'channel_settings');
                $channels = [];
                foreach ($rows as $row) {
                    if (array_key_exists('id', $row)) {
                        $channels[$row['id']] = $row['value'] ?? null;
                    }
                }

                return $channels;
            } catch (\Throwable $e) {

                LogService::error('Failed to load channel settings from CouchDB view', [
                    'exception' => class_basename($e),
                    'message' => $e->getMessage(),
                    'db' => 'channel_settings',
                    'design' => 'all',
                    'view' => 'list',
                ]);

                return [];
            }
        });
    }

    /**
     * Parse channel display name from channel key and settings
     */
    public function parseChannelDisplayName(string $channelKey, array $channels): string
    {
        $channelDisplayName = $channelKey;
        $parts = explode('|', $channelKey);
        $mainChannel = $parts[0];
        $productType = $parts[1] ?? null;

        if (isset($channels[$mainChannel]) && ! empty($channels[$mainChannel]) &&
            isset($channels[$mainChannel]->is_installment) && $channels[$mainChannel]->is_installment) {
            $channelDisplayName = $channels[$mainChannel]->title;
            if (! empty($productType)) {
                $installmentMonth = str_replace(['INSTL_', '_OFFLINE'], '', $productType);
                if (is_numeric($installmentMonth)) {
                    $channelDisplayName .= ' - '.(int) $installmentMonth.' Months';
                }
            }
        }

        return $channelDisplayName;
    }
}
