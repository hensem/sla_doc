<?php

namespace App\Services\Screening;

class PrincipalDataProcessorService
{
    public function processPrincipals($tmMerchant, array $directorRows): array
    {
        $principals = [];
        if (empty($tmMerchant->Merchant->Principal)) {
            return $principals;
        }

        $directorLookups = $this->buildDirectorLookups($directorRows);
        $principalItems = $this->normalizePrincipals($tmMerchant->Merchant->Principal);

        foreach ($principalItems as $i => $principal) {
            $matchedDirector = $this->findMatchedDirector($principal, $directorLookups, $directorRows, $i, count($principalItems));
            $principals[] = $this->buildPrincipalData($principal, $matchedDirector);
        }

        return $principals;
    }

    private function buildDirectorLookups(array $directorRows): array
    {
        $directorBySsn = [];
        $directorByName = [];
        foreach ($directorRows as $dir) {
            $ssn = trim((string) ($dir->SSN ?? ''));
            $name = $this->normalizeName((string) ($dir->Name ?? ''));
            if ($ssn !== '') {
                $directorBySsn[$ssn] = $dir;
            }
            if ($name !== '') {
                $directorByName[$name] = $dir;
            }
        }

        return ['ssn' => $directorBySsn, 'name' => $directorByName];
    }

    private function normalizePrincipals($principals): array
    {
        return is_array($principals) ? $principals : [$principals];
    }

    private function findMatchedDirector($principal, array $directorLookups, array $directorRows, int $index, int $principalCount)
    {
        $principalSsn = trim((string) ($principal->Address->NationalId ?? ''));
        if ($principalSsn !== '' && isset($directorLookups['ssn'][$principalSsn])) {
            return $directorLookups['ssn'][$principalSsn];
        }

        $principalName = $this->normalizeName((string) (($principal->FirstName ?? '').' '.($principal->LastName ?? '')));
        if ($principalName !== '' && isset($directorLookups['name'][$principalName])) {
            return $directorLookups['name'][$principalName];
        }

        // fallback to index mapping when counts align
        if (count($directorRows) === $principalCount) {
            return $directorRows[$index] ?? null;
        }

        return null;
    }

    private function buildPrincipalData($principal, $matchedDirector): array
    {
        return [
            'director_name' => $matchedDirector->Name ?? '',
            'director_national_id' => $matchedDirector->SSN ?? '',
            'match_first_name' => $principal->FirstName ?? '',
            'match_last_name' => $principal->LastName ?? '',
            'match_middle_initial' => $principal->MiddleInitial ?? '',
            'match_address_line1' => $principal->Address->Line1 ?? '',
            'match_address_line2' => $principal->Address->Line2 ?? '',
            'match_city' => $principal->Address->City ?? '',
            'match_state' => $principal->Address->State ?? '',
            'match_country' => $principal->Address->Country ?? '',
            'match_postal_code' => $principal->Address->PostalCode ?? '',
            'match_phone_number' => $principal->Address->PhoneNumber ?? '',
            'match_alt_phone_number' => $principal->Address->AltPhoneNumber ?? '',
            'match_national_id' => $principal->Address->NationalId ?? '',
        ];
    }

    public function normalizeName(string $name): string
    {
        $normalized = preg_replace('/\s+/', ' ', trim(mb_strtolower($name)));

        return $normalized;
    }
}
