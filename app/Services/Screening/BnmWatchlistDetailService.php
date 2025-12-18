<?php

namespace App\Services\Screening;

use App\Models\EForm\Applications;
use App\Models\EForm\DirectorInfo;
use App\Models\Master\ProfileWatchlist;

/**
 * Service for handling BNM Watchlist detail operations and status calculations.
 */
class BnmWatchlistDetailService
{
    public function getBnmWatchlistDetail(int $applicationsId): array
    {
        $application = Applications::find($applicationsId);

        if (! $application) {
            return [
                'status' => 'No Application Found',
                'data' => null,
            ];
        }

        $leadDirector = DirectorInfo::where('applications_id', $applicationsId)->first();
        $directorId = $leadDirector ? $leadDirector->director_infos_nric : '';
        $directorName = $leadDirector ? $leadDirector->director_infos_name : '';

        $company = $application->company ?? '';
        $compRegNo = $application->compRegNo ?? '';

        $watchlistRecords = ProfileWatchlist::query()
            ->when(! empty($company), function ($query) use ($company) {
                $query->orWhere(function ($q) use ($company) {
                    $q->where('value', $company)->where('tag', 'merchant');
                });
            })
            ->when(! empty($compRegNo), function ($query) use ($compRegNo) {
                $query->orWhere(function ($q) use ($compRegNo) {
                    $q->where('value', $compRegNo)->where('tag', 'reg_no');
                });
            })
            ->when(! empty($directorId), function ($query) use ($directorId) {
                $query->orWhere(function ($q) use ($directorId) {
                    $q->where('value', $directorId)->where('tag', 'director_id');
                });
            })
            ->when(! empty($directorName), function ($query) use ($directorName) {
                $query->orWhere(function ($q) use ($directorName) {
                    $q->where('value', $directorName)->where('tag', 'director');
                });
            })
            ->get();

        $watchlistHits = [];
        foreach ($watchlistRecords as $record) {
            $watchlistHits[] = [
                'tag' => $record->tag,
                'value' => $record->value,
                'reason' => $record->reason ?? '',
                'create_date' => $record->create_date ?? '',
            ];
        }

        return [
            'director_name' => $directorName,
            'director_id' => $directorId,
            'company' => $company,
            'comp_reg_no' => $compRegNo,
            'total_hits' => count($watchlistHits),
            'status' => count($watchlistHits) > 0 ? 'Not Clear' : 'Clear',
            'data' => $watchlistHits,
        ];
    }

    public function calculateBnmWatchlistStatus(int $applicationsId, $application): array
    {
        $identifiers = $this->collectWatchlistIdentifiers($applicationsId, $application);

        if (! $identifiers['hasCompany'] && ! $identifiers['hasDirector']) {
            return [
                'result' => 'No Identifiers Available',
                'description' => 'Insufficient data for watchlist screening',
            ];
        }

        $watchlistExists = $this->checkWatchlistMatches($identifiers);

        return [
            'result' => $watchlistExists ? 'Not Clear' : 'Clear',
            'description' => $watchlistExists
                ? 'Regulatory watchlist match found'
                : '0 hits - No matches in regulatory watchlist',
        ];
    }

    private function collectWatchlistIdentifiers(int $applicationsId, $application): array
    {
        $directors = DirectorInfo::where('applications_id', $applicationsId)->get();
        $directorIds = [];
        $directorNames = [];

        foreach ($directors as $director) {
            if (! empty($director->director_infos_nric)) {
                $directorIds[] = $director->director_infos_nric;
            }
            if (! empty($director->director_infos_name)) {
                $directorNames[] = $director->director_infos_name;
            }
        }

        $company = $application->company ?? '';
        $compRegNo = $application->compRegNo ?? '';

        return [
            'directorIds' => $directorIds,
            'directorNames' => $directorNames,
            'company' => $company,
            'compRegNo' => $compRegNo,
            'hasCompany' => ! empty($company) || ! empty($compRegNo),
            'hasDirector' => ! empty($directorIds) || ! empty($directorNames),
        ];
    }

    private function checkWatchlistMatches(array $identifiers): bool
    {
        return ProfileWatchlist::where(function ($query) use ($identifiers) {
            $this->addCompanyChecks($query, $identifiers);
            $this->addDirectorChecks($query, $identifiers);
        })->exists();
    }

    private function addCompanyChecks($query, array $identifiers): void
    {
        if (! empty($identifiers['company'])) {
            $query->orWhere(function ($q) use ($identifiers) {
                $q->where('value', $identifiers['company'])->where('tag', 'merchant');
            });
        }
        if (! empty($identifiers['compRegNo'])) {
            $query->orWhere(function ($q) use ($identifiers) {
                $q->where('value', $identifiers['compRegNo'])->where('tag', 'reg_no');
            });
        }
    }

    private function addDirectorChecks($query, array $identifiers): void
    {
        foreach ($identifiers['directorIds'] as $id) {
            $query->orWhere(function ($q) use ($id) {
                $q->where('value', $id)->where('tag', 'director_id');
            });
        }
        foreach ($identifiers['directorNames'] as $name) {
            $query->orWhere(function ($q) use ($name) {
                $q->where('value', $name)->where('tag', 'director');
            });
        }
    }
}
