<?php

namespace App\Services\Screening;

use stdClass;

class VmssDataProcessorService
{
    public function buildVmssDetail($visaVmssRecord): array
    {
        $matchData = $this->parseScreeningData($visaVmssRecord);
        if (isset($matchData['error']) && is_array($matchData['error'])) {
            return $matchData['error'];
        }

        $matchCriteria = $this->buildMatchCriteria($matchData['data']);
        $merchantDetails = $this->buildMerchantDetails($matchData['merchants']);

        return [
            'status' => 'Screened',
            'ref_id' => $matchData['request_id'],
            'date_of_screening' => $matchData['modify_date'],
            'match_criteria' => $matchCriteria,
            'possible_hits' => $matchData['total'] > 0 ? $matchData['total'].' possible hit(s)' : '',
            'possible_details' => $merchantDetails,
        ];
    }

    private function parseScreeningData($visaVmssRecords): array
    {
        $selectedRecord = $visaVmssRecords;

        $matchRow = [
            'matched_data' => $selectedRecord->matched_data,
            'request_id' => $selectedRecord->request_id,
            'modify_date' => $selectedRecord->modify_date,
        ];

        $matchData = json_decode($matchRow['matched_data']);

        if (! is_object($matchData)) {
            return [
                'error' => [
                    'status' => 'Failed',
                    'error_message' => 'Invalid JSON data',
                ],
            ];
        }

        if (empty(get_object_vars($matchData)) || $matchRow['request_id'] === 'error') {
            $errorMessage = $this->extractVmssErrorMessage($matchData);

            return [
                'error' => [
                    'status' => 'Failed',
                    'error_message' => $errorMessage ?: '',
                ],
            ];
        }

        $possibleMatchesTotal = $matchData->searchTerminatedResponse->possibleMatches->totalCount ?? 0;
        $matchedMerchants = $matchData->searchTerminatedResponse->possibleMatches->matchedRecords ?? [];

        return [
            'data' => $matchData,
            'merchants' => $matchedMerchants,
            'total' => $possibleMatchesTotal,
            'request_id' => $matchRow['request_id'],
            'modify_date' => $matchRow['modify_date'],
        ];
    }

    private function buildMatchCriteria($matchData): array
    {
        $matchCriteria = $matchData->searchTerminatedResponse->searchRequestRef->terminatedRecordSearchCriteria ?? new stdClass;

        return [
            'DBAName' => $matchCriteria->DBAName ?? '',
            'legalName' => $matchCriteria->legalName ?? '',
            'address' => $this->getNestedProperty($matchCriteria, 'address.streetAddress'),
            'city' => $this->getNestedProperty($matchCriteria, 'address.city'),
            'countryOrRegion' => $this->getNestedProperty($matchCriteria, 'address.countryOrRegion'),
            'zipOrPostcode' => $this->getNestedProperty($matchCriteria, 'address.zipOrPostalCode'),
            'businessPhoneNumbers' => $this->getPhoneNumbers($matchCriteria),
            'businessRegistrationNumber' => $matchCriteria->businessRegistrationNumber ?? '',
            'webAddresses' => $this->getWebAddresses($matchCriteria),
            'principals' => $this->getPrincipals($matchCriteria),
        ];
    }

    private function getNestedProperty($object, string $path)
    {
        $keys = explode('.', $path);
        foreach ($keys as $key) {
            if (! isset($object->$key)) {
                return '';
            }
            $object = $object->$key;
        }

        return $object;
    }

    private function getPhoneNumbers($matchCriteria): string
    {
        if (! isset($matchCriteria->businessPhoneNumbers) || ! is_array($matchCriteria->businessPhoneNumbers)) {
            return '';
        }

        return implode(',', $matchCriteria->businessPhoneNumbers);
    }

    private function getWebAddresses($matchCriteria): string
    {
        if (! isset($matchCriteria->webAddresses) || ! is_array($matchCriteria->webAddresses)) {
            return '';
        }

        return implode(',', $matchCriteria->webAddresses);
    }

    private function getPrincipals($matchCriteria): array
    {
        if (! isset($matchCriteria->principals)) {
            return [];
        }

        return array_map(function ($principal) {
            return $principal->name ?? '';
        }, (array) $matchCriteria->principals);
    }

    private function buildMerchantDetails($matchedMerchants): array
    {
        $merchantDetails = [];

        foreach ($matchedMerchants as $merchantInfo) {
            $acquirerInfo = $merchantInfo->acquirerBID.(! empty($merchantInfo->acquirerName) ? '-'.$merchantInfo->acquirerName : '');

            $merchantDetails[] = [
                'listed_by' => $acquirerInfo,
                'merchant_contact' => [
                    'name' => $merchantInfo->terminatedRecord->DBAName ?? '',
                    'legal_name' => $merchantInfo->terminatedRecord->legalName ?? '',
                    'country_region' => $merchantInfo->terminatedRecord->address->countryOrRegion ?? '',
                    'street_address' => $merchantInfo->terminatedRecord->address->streetAddress ?? '',
                    'city_town' => $merchantInfo->terminatedRecord->address->city ?? '',
                    'state_province' => $merchantInfo->terminatedRecord->address->stateOrProvince ?? '',
                    'postal_code' => $merchantInfo->terminatedRecord->address->zipOrPostalCode ?? '',
                    'email_address' => $merchantInfo->terminatedRecord->businessEmailAddress ?? '',
                    'phone_numbers' => $merchantInfo->terminatedRecord->businessPhoneNumbers ?? [],
                ],
                'merchant_details' => [
                    'category_codes' => $merchantInfo->terminatedRecord->merchantCategoryCodes ?? [],
                    'web_addresses' => $merchantInfo->terminatedRecord->webAddresses ?? [],
                    'tax_id' => $merchantInfo->terminatedRecord->taxID ?? '',
                    'business_registration_number' => $merchantInfo->terminatedRecord->businessRegistrationNumber ?? '',
                ],
                'financial_accounts' => array_map(function ($account) {
                    return [
                        'financial_institution_id' => $account->financialInstitutionID ?? '',
                        'financial_account_number' => $account->financialAccountNumber ?? '',
                        'iban' => $account->intBankAccountNumber ?? '',
                    ];
                }, $merchantInfo->terminatedRecord->financialAccts ?? []),
                'principals' => array_map(function ($principal) {
                    return [
                        'name' => $principal->name ?? '',
                        'business_phone_number' => $principal->businessPhoneNumber ?? '',
                        'business_email_address' => $principal->businessEmailAddress ?? '',
                        'ssn' => $principal->SSN ?? '',
                        'driver_license_number' => $principal->driverLicenseNumber ?? '',
                        'resident_id_or_national_id' => $principal->residentIDOrNationalID ?? '',
                        'passport_number' => $principal->passportNumber ?? '',
                    ];
                }, $merchantInfo->terminatedRecord->principals ?? []),
                'contract_details' => [
                    'listed_by' => $acquirerInfo,
                    'listed_in' => $merchantInfo->terminatedRecord->acquirerCountryOrRegion ?? '',
                    'contract_start_date' => $merchantInfo->terminatedRecord->contractStartDate ?? '',
                    'contract_end_date' => $merchantInfo->terminatedRecord->contractEndDate ?? '',
                    'primary_listing_reason' => $merchantInfo->terminatedRecord->primaryListingReason ?? '',
                    'secondary_listing_reason' => $merchantInfo->terminatedRecord->secondaryListingReason ?? '',
                ],
            ];
        }

        return $merchantDetails;
    }

    public function calculateVmssScore(bool $visaVmss, ?object $visaVmssRecord): array
    {
        if (! $visaVmss) {
            return [
                'result' => 'Not Screened',
                'description' => 'VMSS merchant screening not enabled',
            ];
        }

        if (! $visaVmssRecord) {
            return [
                'result' => 'Not Screened',
                'description' => 'No VMSS screening data found',
            ];
        }

        if ($visaVmssRecord->request_id === 'error') {
            $errorMessage = $this->extractVmssErrorMessage($this->safelyDecodeJson($visaVmssRecord->matched_data ?? ''));

            return [
                'result' => $errorMessage ?: 'Failed',
                'description' => 'VMSS screening encountered an error',
            ];
        }

        $decoded = $this->safelyDecodeJson($visaVmssRecord->matched_data ?? '');
        if ($decoded === null) {
            return [
                'result' => 'Failed',
                'description' => 'VMSS screening data processing failed',
            ];
        }

        $hitCount = $this->extractVmssHitCount($decoded);

        return [
            'result' => $hitCount === 0 ? 'Clear' : $hitCount.' hit(s)',
            'description' => $hitCount === 0
                ? '0 hits - No adverse merchant screening findings'
                : $hitCount.' hit(s) - Adverse merchant findings detected',
        ];
    }

    private function extractVmssErrorMessage($decoded): ?string
    {
        if (! $decoded || ! isset($decoded->status)) {
            return isset($decoded->message) ? $decoded->message : null;
        }

        $status = $decoded->status;

        if (is_object($status)) {
            return $status->statusDescription ?? 'Error detected';
        }

        if (is_array($status) && isset($status['statusDescription'])) {
            return $status['statusDescription'];
        }

        if (is_string($status)) {
            return $status;
        }

        return null;
    }

    private function extractVmssHitCount($decoded): int
    {
        if (! isset($decoded->searchTerminatedResponse) ||
            ! isset($decoded->searchTerminatedResponse->possibleMatches)) {
            return 0;
        }

        $possibleMatches = $decoded->searchTerminatedResponse->possibleMatches;

        // Check structure variations
        if (isset($possibleMatches->totalCount)) {
            return (int) $possibleMatches->totalCount;
        }

        if (is_array($possibleMatches)) {
            return count($possibleMatches);
        }

        return 0;
    }

    private function safelyDecodeJson(string $jsonString)
    {
        if (empty($jsonString)) {
            return null;
        }

        $decoded = json_decode($jsonString);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : null;
    }
}
