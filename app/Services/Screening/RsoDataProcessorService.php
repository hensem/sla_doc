<?php

namespace App\Services\Screening;

use stdClass;

class RsoDataProcessorService
{
    public function buildDocument($rsoRecord): array
    {
        if (empty($rsoRecord->postback_data) ||
            json_decode($rsoRecord->postback_data) === null) {
            return $this->createPendingDocument($rsoRecord);
        }

        $rsoData = json_decode($rsoRecord->postback_data);
        $owners = $this->processRsoOwners($rsoData);

        return [
            'document_id' => $rsoRecord->document_id,
            'status' => $rsoData->os_systemStatus ?? 'Unknown',
            'scorecard_summary' => $this->buildScorecardSummary($rsoData),
            'business_info' => $this->buildBusinessInfo($rsoData),
            'merchant_details' => $this->buildMerchantDetails($rsoData),
            'owners' => $this->buildOwnersArray($owners),
            'scores' => $this->buildScores($rsoData),
            'business_longevity' => $this->buildBusinessLongevity($rsoData),
            'aex_keyword_search' => $this->buildAexKeywordSearch($rsoData),
            'aex_negative_file' => $this->buildAexNegativeFile($rsoData),
            'web_crawl' => $this->buildWebCrawl($rsoData),
            'processing_profile' => $this->buildProcessingProfile($rsoData),
            'create_date' => $rsoRecord->create_date,
        ];
    }

    private function createPendingDocument($rsoRecord): array
    {
        return [
            'document_id' => $rsoRecord->document_id,
            'status' => 'Pending',
            'data' => null,
            'create_date' => $rsoRecord->create_date,
        ];
    }

    private function processRsoOwners($rsoData): array
    {
        $owners = [];
        foreach ($rsoData as $key => $value) {
            if (strpos($key, 'Owner') !== 0) {
                continue;
            }
            $parts = explode('_', $key, 2);
            if (count($parts) < 2) {
                continue;
            }
            [$lbl, $field] = $parts;
            if (! isset($owners[$lbl])) {
                $owners[$lbl] = new stdClass;
            }
            if (empty($value) && $field == 'FirstName') {
                $owners[$lbl]->$field = [];

                continue;
            }
            $owners[$lbl]->$field = ! empty($value) ? $value : '-';
        }

        return $owners;
    }

    private function buildScorecardSummary($rsoData): array
    {
        return [
            'overall_score' => $rsoData->os_score ?? '',
            'recommendation' => $rsoData->os_systemStatus ?? '',
            'assigned_underwriter' => $rsoData->underwriter ?? '',
            'underwriter_decision' => $rsoData->underwriter_Decision ?? '',
        ];
    }

    private function buildBusinessInfo($rsoData): array
    {
        return [
            'dba_name' => $rsoData->Business_DBA ?? '',
            'legal_name' => $rsoData->Business_LegalName ?? '',
            'product_service_description' => $rsoData->Business_ProductServiceDescription ?? '',
            'mcc_code' => $rsoData->Business_MCC ?? '',
            'mcc_description' => $rsoData->Business_MCCDescription ?? '',
            'type_of_business' => $rsoData->Business_TypeOfBusiness ?? '',
            'website' => $rsoData->Business_Website ?? '',
            'application_id' => $rsoData->Business_ApplicationId ?? '',
            'start_date' => $rsoData->Business_StartDate ?? '',
            'months_in_business' => $rsoData->Business_MonthsInBusiness ?? '',
        ];
    }

    private function buildMerchantDetails($rsoData): array
    {
        return [
            'address' => $rsoData->Business_LocationAddress1 ?? '',
            'phone' => $rsoData->Business_Phone ?? '',
            'tax_id' => $rsoData->Business_TaxID ?? '',
            'city' => $rsoData->Business_LocationCity ?? '',
            'state' => $rsoData->Business_LocationStateProvince ?? '',
            'postal_code' => $rsoData->Business_LocationZipPostal ?? '',
            'country' => $rsoData->Business_Country ?? '',
        ];
    }

    private function buildOwnersArray($owners): array
    {
        $ownerArray = [];
        foreach (array_keys($owners) as $lbl) {
            if (is_array($owners[$lbl]->FirstName)) {
                continue; // Skip empty owners
            }
            $ownerArray[] = [
                'first_name' => $owners[$lbl]->FirstName ?? '',
                'last_name' => $owners[$lbl]->LastName ?? '',
                'birth_date' => $owners[$lbl]->BirthDate ?? '',
                'ssn' => $owners[$lbl]->SSN ?? '',
                'address' => $owners[$lbl]->Address1 ?? '',
                'city' => $owners[$lbl]->AddressCity ?? '',
                'state' => $owners[$lbl]->AddressStateProvince ?? '',
                'postal_code' => $owners[$lbl]->AddressZipPostal ?? '',
                'country' => $owners[$lbl]->Country ?? '',
                'phone' => $owners[$lbl]->Phone ?? '',
                'email' => $owners[$lbl]->Email ?? '',
                'percent_ownership' => $owners[$lbl]->PercentOwnership ?? '',
                'ip_address' => $owners[$lbl]->SigningIPAddress ?? '',
            ];
        }

        return $ownerArray;
    }

    private function buildScores($rsoData): array
    {
        return [
            'page_3_score' => $rsoData->page_3_score ?? '',
            'page_4_score' => $rsoData->page_4_score ?? '',
            'page_5_score' => $rsoData->page_5_score ?? '',
            'business_longevity_score' => $rsoData->business_longevity_Business_normalizedScore ?? '',
            'aex_keyword_score' => $rsoData->aex_keywordSearch_Business_normalizedScore ?? '',
            'kyc_ofac_score' => $rsoData->kyc_ofac_Business_normalizedScore ?? '',
            'kyc_prohibited_phrase_score' => $rsoData->kyc_prohibitedPhrase_Business_normalizedScore ?? '',
            'kyc_whois_score' => $rsoData->kyc_whoIs_Business_normalizedScore ?? '',
            'kyc_google_rating_score' => $rsoData->kyc_googlePlaces_Business_normalizedScore ?? '',
        ];
    }

    private function buildBusinessLongevity($rsoData): array
    {
        return [
            'business_start_date' => $rsoData->Business_StartDate ?? '',
            'months_in_business' => $rsoData->Business_MonthsInBusiness ?? '',
            'score' => $rsoData->business_longevity_Business_normalizedScore ?? '',
            'recommendation' => $this->arrayToString($rsoData->business_longevity_Business_recommendation ?? null),
        ];
    }

    private function buildAexKeywordSearch($rsoData): array
    {
        return [
            'keywords_found' => $this->arrayToString($rsoData->aex_keywordSearch_Business_keywordsFound ?? null),
            'total_keywords_found' => $rsoData->aex_keywordSearch_Business_totalKeywordsFound ?? '',
            'prohibited_keywords' => $rsoData->aex_keywordSearch_Business_prohibitedKeywords ?? '',
            'restricted_keywords' => $rsoData->aex_keywordSearch_Business_restrictedKeywords ?? '',
            'score' => $rsoData->aex_keywordSearch_Business_normalizedScore ?? '',
            'recommendation' => $this->arrayToString($rsoData->aex_keywordSearch_Business_recommendation ?? null),
        ];
    }

    private function buildAexNegativeFile($rsoData): array
    {
        return [
            'negative_file_ref_id' => $this->arrayToString($rsoData->aex_negativeFile_None_negativeFile_RefId ?? null),
            'file_hit' => $rsoData->aex_negativeFile_None_negativeFile_FileHit ?? '',
        ];
    }

    private function buildWebCrawl($rsoData): array
    {
        return [
            'kyc_ofac_count' => $rsoData->kyc_ofac_Business_count ?? '',
            'kyc_ofac_score' => $rsoData->kyc_ofac_Business_normalizedScore ?? '',
            'kyc_phishing_count' => $rsoData->kyc_malwareDetections_Business_phishings ?? '',
            'kyc_malware_count' => $rsoData->kyc_malwareDetections_Business_malwares ?? '',
            'kyc_prohibited_phrase_count' => $this->countArray($rsoData->kyc_prohibitedPhrase_Business_prohibited ?? null),
            'kyc_prohibited_phrases' => $this->arrayToString($rsoData->kyc_prohibitedPhrase_Business_prohibited ?? null),
            'kyc_prohibited_phrase_score' => $rsoData->kyc_prohibitedPhrase_Business_normalizedScore ?? '',
            'kyc_prohibited_phrase_recommendation' => $rsoData->kyc_prohibitedPhrase_Business_recommendation ?? '',
            'domain_longevity' => $rsoData->kyc_whoIs_Business_domainLongevity ?? '',
            'registration_date' => $rsoData->kyc_whoIs_Business_registrationDate ?? '',
            'whois_score' => $rsoData->kyc_whoIs_Business_normalizedScore ?? '',
            'google_rating' => $rsoData->kyc_googlePlaces_Business_rating ?? '',
            'google_num_ratings' => $rsoData->kyc_googlePlaces_Business_numRatings ?? '',
            'google_rating_score' => $rsoData->kyc_googlePlaces_Business_normalizedScore ?? '',
            'google_location_url' => $rsoData->kyc_googlePlaces_Business_locationUrl ?? '',
            'closed_business_flag' => $rsoData->kyc_openCorporates_Business_inactive ?? '',
            'closed_business_recommendation' => $this->arrayToString($rsoData->kyc_openCorporates_Business_recommendation ?? null),
        ];
    }

    private function buildProcessingProfile($rsoData): array
    {
        return [
            'monthly_sales_volume' => $rsoData->Business_MonthlySalesVolume ?? '',
            'average_ticket_amount' => $rsoData->Business_AverageTicketAmount ?? '',
            'maximum_ticket_amount' => $rsoData->Business_MaximumTicketAmount ?? '',
        ];
    }

    private function arrayToString($value): string
    {
        if (is_array($value)) {
            return implode(', ', $value);
        }

        return $value ?? '';
    }

    private function countArray($value): int
    {
        if (is_array($value)) {
            return count($value);
        }
        if (is_string($value) && $value !== '') {
            return count(explode(',', $value));
        }

        return 0;
    }

    public function calculateRsoScore(bool $rso, ?object $rsoRecord): array
    {
        if (! $rsoRecord) {
            return $this->getRsoNotScreenedResult($rso);
        }

        if ($rso && $this->isRsoDataInvalid($rsoRecord)) {
            return $this->getRsoPendingResult();
        }

        $rsoStatus = $this->extractRsoStatus($rso, $rsoRecord);

        if ($rsoStatus !== null) {
            return $this->getRsoCompletedResult($rsoStatus);
        }

        return $this->getRsoNotScreenedResult($rso);
    }

    private function isRsoDataInvalid(?object $rsoRecord): bool
    {
        return empty($rsoRecord->postback_data) || $this->safelyDecodeJson($rsoRecord->postback_data) === null;
    }

    private function extractRsoStatus(bool $rso, ?object $rsoRecord): ?string
    {
        if (! $rso || ! $rsoRecord) {
            return null;
        }

        $decoded = $this->safelyDecodeJson($rsoRecord->postback_data);

        return $decoded ? ($decoded->os_systemStatus ?? null) : null;
    }

    private function getRsoNotScreenedResult(bool $rso): array
    {
        return [
            'result' => $rso ? 'Screened and pending post back from RSO' : 'Not Screened',
            'description' => $rso ? 'Awaiting RSO assessment - Postback not received' : 'RSO screening not configured',
        ];
    }

    private function getRsoPendingResult(): array
    {
        return [
            'result' => 'Screened and pending post back from RSO',
            'description' => 'Awaiting RSO assessment - Postback not received',
        ];
    }

    private function getRsoCompletedResult(string $rsoStatus): array
    {
        return [
            'result' => $rsoStatus,
            'description' => $rsoStatus.' - Risk officer assessment completed',
        ];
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
