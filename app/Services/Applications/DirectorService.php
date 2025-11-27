<?php

namespace App\Services\Applications;

use App\Models\EForm\Applications;
use App\Models\EForm\DirectorInfo;
use Exception;

class DirectorService
{
    public function getApplicationDirectorInfo(int $applicationsId): array
    {
        try {
            $application = Applications::with('directorInfos')->find($applicationsId);

            if (! $application || $application->directorInfos->isEmpty()) {
                return [];
            }

            $directorData = $application->directorInfos->map(function ($director) {
                return [
                    'applications_id' => $director->applications_id,
                    'director_infos_id' => $director->director_infos_id,
                    'director_infos_name' => $director->director_infos_name,
                    'director_types_id' => $director->director_types_id,
                    'director_types_title' => null, // Assuming this needs to be fetched from another table or mapped
                    'director_infos_nationality' => $director->director_infos_nationality,
                    'director_infos_nric' => $director->director_infos_nric,
                    'director_infos_share' => $director->director_infos_share,
                ];
            })->toArray();

            return $directorData;

        } catch (Exception $e) {
            throw new Exception('Failed to fetch director information: '.$e->getMessage(), 0, $e);
        }
    }

    public function updateApplicationDirectorInfo($data)
    {
        // find the specific director info to update
        $query = DirectorInfo::where('applications_id', $data->applications_id);
        if ($data->has('director_infos_id') && $data->director_infos_id) {
            $query->where('director_infos_id', $data->director_infos_id);
        }
        $directorInfo = $query->first();

        // update if found data
        if ($directorInfo) {
            $updatedArr = [
                'modify_date' => date('Y-m-d H:i:s'),
            ];

            // Dynamically add fields from $data to $updatedArr
            foreach ($data->validated() as $key => $value) {
                if ($key !== 'applications_id') {
                    $updatedArr[$key] = $value;
                }
            }

            DirectorInfo::where('director_infos_id', $directorInfo->director_infos_id)->update($updatedArr);

            return $data->applications_id;
        }

        return false;
    }
}
