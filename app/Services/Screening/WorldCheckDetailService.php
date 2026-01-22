<?php

namespace App\Services\Screening;

use App\Models\EForm\ApplicationPepInfo;

/**
 * Service for handling World Check detail operations and PEP screening calculations.
 */
class WorldCheckDetailService
{
    public function getWorldCheckDetail(int $applicationsId): array
    {
        $pepInfoRecords = ApplicationPepInfo::where('applications_id', $applicationsId)
            ->orderBy('matched_score', 'desc')
            ->orderByRaw("FIELD(matched_strength, 'EXACT', 'STRONG', 'MEDIUM')")
            ->get();

        $pepTemplateUrl = 'https://worldcheck.refinitiv.com/#/accelus/fsp/%7B%22location%22%3A%22%3Flocale%3Den-GB%23%2Ffsp%2Fcase%2F<case_system_id>%2Fview%2Fworldcheck%2F%257B%2522from%2522%253A%2522parent-case-manager%2522%257D%22%7D';

        $structuredProfiles = [];

        foreach ($pepInfoRecords as $pepRecord) {
            $profile = $this->safeJsonDecode($pepRecord->matched_data ?? '');
            if ($profile === null) {
                continue; // Skip invalid or empty JSON data
            }

            $caseSystemId = null;
            if (! empty($pepRecord->case_id)) {
                [$caseSystemId] = explode(':', $pepRecord->case_id);
            }
            $worldcheckUrl = $caseSystemId ? str_replace('<case_system_id>', $caseSystemId, $pepTemplateUrl) : 'https://worldcheck.refinitiv.com';

            // Process profile data through smaller methods
            $birthInfo = $this->processBirthInfo($profile);
            $countryLocations = $this->processCountryLocations($profile);
            $identityDocuments = $this->processIdentityDocuments($profile);
            $linkedCompanies = $this->processLinkedCompanies($profile);
            $linkedIndividuals = $this->processLinkedIndividuals($profile);
            $keywords = $this->processKeywords($profile);
            $pepRoles = $this->processPepRoles($profile);
            $biography = $this->processBiographyDetails($profile);

            $data = [
                'profile' => $profile,
                'birthInfo' => $birthInfo,
                'countryLocations' => $countryLocations,
                'identityDocuments' => $identityDocuments,
                'linkedCompanies' => $linkedCompanies,
                'linkedIndividuals' => $linkedIndividuals,
                'keywords' => $keywords,
                'pepRoles' => $pepRoles,
                'biography' => $biography,
            ];
            $structuredProfiles[] = $this->buildProfileData($data, $worldcheckUrl);
        }

        return $structuredProfiles;
    }

    private function processBirthInfo($profile): array
    {
        $birthEvent = null;

        $birthday = array_reduce($profile->reference->events ?? [], function ($out, $event) use (&$birthEvent) {
            if (($event->type ?? null) === 'BIRTH') {
                $birthEvent = $event;

                return $event->fullDate ?? 'Unavailable';
            }

            return $out;
        }, 'Unavailable');

        $birthRegion = $birthEvent ? ($birthEvent->address->region ?? 'Unavailable') : 'Unavailable';

        return [$birthday, $birthRegion];
    }

    private function processCountryLocations($profile): array
    {
        $addresses = $profile->reference->addresses ?? [];

        return array_map(function ($address, $i) {
            return [
                'location_number' => $i + 1,
                'city' => $address->city ?? '',
                'region' => $address->region ?? '',
            ];
        }, $addresses, array_keys($addresses));
    }

    private function processIdentityDocuments($profile): array
    {
        $docs = $profile->reference->identityDocuments ?? [];

        return array_map(function ($document) {
            return [
                'type' => $document->locationType->name ?? '',
                'number' => $document->number ?? '',
                'country' => $document->locationType->country->name ?? '',
            ];
        }, $docs);
    }

    private function processLinkedCompanies($profile): array
    {
        return array_reduce($profile->reference->associates ?? [], function ($out, $assoc) {
            if (($assoc->entityType ?? '') !== 'ORGANISATION') {
                return $out;
            }
            $out[] = [
                'name' => $assoc->targetPrimaryName ?? '',
                'categories' => implode('/', $assoc->targetCategories ?? []),
                'relationship' => $assoc->category ?? '',
            ];

            return $out;
        }, []);
    }

    private function processLinkedIndividuals($profile): array
    {
        return array_reduce($profile->reference->associates ?? [], function ($out, $assoc) {
            if (($assoc->entityType ?? '') !== 'INDIVIDUAL') {
                return $out;
            }
            $out[] = [
                'name' => $assoc->targetPrimaryName ?? '',
                'categories' => implode('/', $assoc->targetCategories ?? []),
                'relationship' => $assoc->category ?? '',
            ];

            return $out;
        }, []);
    }

    private function processKeywords($profile): array
    {
        $sources = $profile->reference->sources ?? [];

        $keywords = [];
        $sicSources = [];
        $pepSubs = [];

        foreach ($sources as $source) {
            $abbr = $source->abbreviation ?? '';

            if (strpos($abbr, 'PEP') !== false) {
                $pepSubs[] = [
                    'abbreviation' => $abbr,
                    'name' => $source->name ?? '',
                    'type' => $source->type->category->name ?? '',
                    'country' => $source->regionOfAuthority ?? '',
                ];

                continue;
            }

            if ($abbr === 'M:2C8') {
                $sicSources[] = [
                    'abbreviation' => $abbr,
                    'name' => $source->name ?? '',
                    'type' => $source->type->category->name ?? '',
                    'country' => $source->regionOfAuthority ?? '',
                ];

                continue;
            }

            $keywords[] = [
                'abbreviation' => $abbr,
                'name' => $source->name ?? '',
                'type' => $source->type->category->name ?? '',
                'country' => $source->regionOfAuthority ?? '',
            ];
        }

        return [$keywords, $sicSources, $pepSubs];
    }

    private function processPepRoles($profile): array
    {
        return array_map(function ($role) {
            $identifier = $role->source->identifier ?? '';

            $roleLevel = strlen($identifier) > 7 ? substr($identifier, 7) : '';

            return [
                'title' => $role->title ?? '',
                'role_level' => $roleLevel,
                'source' => $role->source->name ?? '',
                'bio' => $role->source->type->category->description ?? '',
                'status' => $role->source->providerSourceStatus ?? '',
                'start_date' => $role->start ?? 'N/A',
                'end_date' => $role->end ?? 'N/A',
            ];
        }, $profile->reference->roles ?? []);
    }

    private function processBiographyDetails($profile): array
    {
        $details = $profile->reference->details ?? [];

        $bio = $this->findDetail($details, 'BIOGRAPHY');
        $reports = $this->findDetail($details, 'REPORTS');
        $identification = $this->findDetail($details, 'IDENTIFICATION');
        $sanction = $this->findDetail($details, 'SANCTION');

        return [
            'biography_text' => $bio->text ?? '',
            'reports_text' => $reports->text ?? '',
            'identification_text' => $identification->text ?? '',
            'sanction_text' => $sanction->text ?? '',
        ];
    }

    private function findDetail(array $details, string $type)
    {
        $detail = current(array_filter($details, function ($det) use ($type) {
            return ($det->detailType ?? '') === $type;
        }));

        // --- FIX: validate before returning ---
        return is_object($detail) ? $detail : null;
    }

    private function buildProfileData(array $data, $worldcheckUrl): array
    {
        $profile = $data['profile'];
        $birthInfo = $data['birthInfo'];
        $countryLocations = $data['countryLocations'];
        $identityDocuments = $data['identityDocuments'];
        $linkedCompanies = $data['linkedCompanies'];
        $linkedIndividuals = $data['linkedIndividuals'];
        $keywords = $data['keywords'];
        $pepRoles = $data['pepRoles'];
        $biography = $data['biography'];

        [$birthday, $birthRegion] = $birthInfo;
        [$keywordsArr, $sicSources, $pepSubs] = $keywords;

        // Title
        $title = array_reduce($profile->reference->names ?? [], function ($out, $name) {
            return $name->prefix ?? $out;
        }, 'Not applicable');

        // Position
        $position = '';
        if (! empty($profile->reference->roles)) {
            $lastRole = end($profile->reference->roles);
            $position = $lastRole->title ?? '';
        }

        // SIC category name (validate before use)
        $sicCat = current(array_filter($profile->reference->sources ?? [], function ($src) {
            return (($src->type->name ?? '') === 'Special Interest Categories')
                || (($src->abbreviation ?? '') === 'M:2C8');
        }));
        $sicName = is_object($sicCat) ? ($sicCat->name ?? '') : '';

        return [
            'reference_id' => $profile->referenceId ?? '',
            'match_strength' => $profile->matchStrength ?? '',
            'match_score' => $profile->matchScore ?? '',
            'submitted_term' => $profile->submittedTerm ?? '',
            'creation_date' => $profile->creationDate ?? '',
            'matched_term' => $profile->matchedTerm ?? '',
            'dataset_categories' => implode('/', $profile->categories ?? []),
            'category' => $profile->category ?? '',
            'subcategory' => $profile->reference->subCategory ?? '',
            'pep_status' => $profile->pepStatus ?? '',
            'name' => $profile->matchedTerm ?? '',
            'special_interest_category' => $sicName,
            'gender' => $profile->gender ?? '',
            'date_of_birth' => $birthday,
            'place_of_birth' => $birthRegion,
            'citizenship' => isset($profile->reference->addresses[0])
                ? (($profile->reference->addresses[0]->country->name ?? '').' ('.
                    ($profile->reference->addresses[0]->country->code ?? '').')')
                : '',
            'country_locations_count' => count($profile->reference->addresses ?? []),
            'country_locations' => $countryLocations,
            'identity_documents' => $identityDocuments,
            'title' => $title,
            'position' => $position,
            'entered_date' => $profile->entityCreationDate ?? '',
            'updated_date' => $profile->entityModificationDate ?? '',
            'update_categorization' => $profile->reference->updateCategory ?? '',
            'aliases' => array_map(fn ($name) => $name->fullName ?? '', $profile->reference->names ?? []),
            'keywords' => $keywordsArr,
            'special_interest_categories_keywords' => $sicSources,
            'pep_subcategories_keywords' => $pepSubs,
            'biography' => $biography,
            'pep_role_details' => $pepRoles,
            'linked_companies' => $linkedCompanies,
            'linked_individuals' => $linkedIndividuals,
            'external_sources' => array_map(function ($link) {
                return [
                    'is_photo' => (! empty($link->tags) && $link->tags[0] === 'PHOTO'),
                    'url' => $link->uri ?? '',
                ];
            }, $profile->reference->weblinks ?? []),
            'worldcheck_link' => $worldcheckUrl,
        ];
    }

    public function calculateWorldCheckScore(int $applicationsId, bool $pep): array
    {
        if (! $pep) {
            return [
                'result' => 'Not Screened',
                'description' => 'PEP screening not configured',
            ];
        }

        $pepInfoRecords = ApplicationPepInfo::select(
            'director_infos_id', 'name', 'nationality', 'case_id', 'matched', 'matched_score', 'matched_strength', 'matched_data', 'create_date'
        )
            ->where('applications_id', $applicationsId)
            ->orderBy('create_date', 'desc')
            ->get();

        $processedPepProfiles = [];

        foreach ($pepInfoRecords as $pepRecord) {
            $raw = $pepRecord->matched_data ?? '';
            $decoded = null;

            if (! empty($raw)) {
                $decoded = $this->safeJsonDecode($raw);
            }

            if ($decoded !== null) {
                $processedPepProfiles[] = [
                    'profile' => $decoded,
                    'score' => $pepRecord->matched_score ?? null,
                    'strength' => $pepRecord->matched_strength ?? null,
                ];
            }
        }

        $hitCount = count($processedPepProfiles);
        $result = 'Clear';
        $description = '0 hits - No matches in sanctions/PEP databases';
        if ($hitCount > 0) {
            $result = $hitCount.' hit(s)';
            $description = $hitCount.' hit(s) - Potential PEP matches found';
        }

        return [
            'result' => $result,
            'description' => $description,
        ];
    }

    private function safeJsonDecode(string $raw)
    {
        if (trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw);
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Decoding failed; silently return null as caller will skip invalid data
            return null;
        }

        return $decoded;
    }
}
