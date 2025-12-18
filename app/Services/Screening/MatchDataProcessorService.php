<?php

namespace App\Services\Screening;

class MatchDataProcessorService
{
    protected PrincipalDataProcessorService $principalProcessor;

    public function __construct(PrincipalDataProcessorService $principalProcessor)
    {
        $this->principalProcessor = $principalProcessor;
    }

    public function extractMerchants($matchData): array
    {
        if (! is_object($matchData)) {
            return [[], null];
        }

        $terminationInquiry = $matchData->TerminationInquiry ?? null;
        $refId = $this->extractRefId($terminationInquiry);
        $terminatedMerchants = $this->extractTerminatedMerchants($terminationInquiry);

        return [$terminatedMerchants, $refId];
    }

    public function extractRefId($terminationInquiry): ?string
    {
        if (! $terminationInquiry || ! isset($terminationInquiry->Ref)) {
            return null;
        }
        preg_match("/(\d{4,})/", $terminationInquiry->Ref, $ref);

        return isset($ref[1]) ? $ref[1] : null;
    }

    public function extractTerminatedMerchants($terminationInquiry): array
    {
        $terminatedMerchants = [];
        if (! $terminationInquiry || ! isset($terminationInquiry->PossibleMerchantMatches)) {
            return $terminatedMerchants;
        }
        $possibleMatches = $terminationInquiry->PossibleMerchantMatches;
        if (! is_array($possibleMatches) || empty($possibleMatches) || ! isset($possibleMatches[0]) || ! is_object($possibleMatches[0])) {
            return $terminatedMerchants;
        }
        $first = $possibleMatches[0];
        if (isset($first->TerminatedMerchant) && is_array($first->TerminatedMerchant)) {
            $terminatedMerchants = $first->TerminatedMerchant;
        }

        return $terminatedMerchants;
    }

    public function getTerminationReason($code)
    {
        return [
            '01' => 'Account Data Compromise',
            '02' => 'Common Point of Purchase (CPP)',
            '03' => 'Laundering',
            '04' => 'Excessive Chargebacks',
            '05' => 'Excessive Fraud',
            '06' => 'Reserved for Future Use (N/A)',
            '08' => 'Mastercard Questionable Merchant Audit Program',
            '09' => 'Bankruptcy/Liquidation/Insolvency',
            '10' => 'Violation of Standards',
            '11' => 'Merchant Collusion',
            '12' => 'PCI Data Security Standard Noncompliance',
            '13' => 'Illegal Transactions',
            '14' => 'Identity Theft',
            '00' => 'Questionable Merchant/Under Investigation',
            '20' => 'Mastercard Questionable Merchant Audit Program',
            '21' => 'Listing under Privacy Review',
            '24' => 'Illegal Transactions',
        ][$code] ?? 'Unknown';
    }

    public function processMerchant(array $terminatedMerchants, int $page, int $totalHits, ?string $refId, array $directorRows): array
    {
        if (! isset($terminatedMerchants[$page - 1])) {
            return [];
        }

        $tmMerchant = $terminatedMerchants[$page - 1];
        $terReasonCode = $tmMerchant->Merchant->TerminationReasonCode ?? '';
        $terReason = $this->getTerminationReason($terReasonCode);

        $principals = $this->principalProcessor->processPrincipals($tmMerchant, $directorRows);

        return [
            'current_page' => $page,
            'total_hits' => $totalHits,
            'ref' => $refId,
            'merchant' => $tmMerchant->Merchant ?? null,
            'termination_reason_code' => $terReasonCode,
            'termination_reason' => $terReason,
            'merchant_match' => $tmMerchant->MerchantMatch ?? null,
            'principals' => $principals,
        ];
    }

    public function calculateMatchScore(string $matchDataJson): array
    {
        $decoded = $this->safelyDecodeJson($matchDataJson);
        $matchCount = $this->extractMatchTerminatedCount($decoded ?? (object) []);

        return [
            'result' => $matchCount === 0 ? 'Clear' : $matchCount.' hit(s)',
            'description' => $matchCount === 0
                ? '0 hits - No previous terminated accounts found'
                : $matchCount.' hit(s) - Previous terminations discovered',
        ];
    }

    private function extractMatchTerminatedCount($decoded): int
    {
        if ($decoded === null || ! isset($decoded->TerminationInquiry)) {
            return 0;
        }

        $terminationInquiry = $decoded->TerminationInquiry;
        if (! isset($terminationInquiry->PossibleMerchantMatches)) {
            return 0;
        }

        $possibleMatches = $this->normalizeToArray($terminationInquiry->PossibleMerchantMatches);

        return $this->countTerminatedMerchants($possibleMatches);
    }

    private function normalizeToArray($value)
    {
        return is_array($value) ? $value : (array) $value;
    }

    private function countTerminatedMerchants(array $possibleMatches): int
    {
        if (empty($possibleMatches) || ! isset($possibleMatches[0]) || ! is_object($possibleMatches[0])) {
            return 0;
        }

        $first = $possibleMatches[0];
        $terminatedMerchants = isset($first->TerminatedMerchant)
            ? $this->normalizeToArray($first->TerminatedMerchant)
            : [];

        return count($terminatedMerchants);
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
