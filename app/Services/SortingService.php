<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class SortingService
{
    /**
     * Apply sorting to a query builder based on order configuration.
     *
     * @param  array  $orderList  Array of order configurations [['by' => 'field', 'in' => 'asc|desc'], ...]
     * @param  array  $allowedFields  Array of allowed sortable fields
     * @param  array  $fieldMappings  Optional field name mappings ['alias' => 'actual_column']
     * @param  array  $complexMappings  Optional complex mappings requiring joins [['field' => 'handler']]
     * @param  string  $defaultSort  Default sort field
     * @param  string  $defaultDirection  Default sort direction
     * @return array|null Returns ['column' => 'field', 'direction' => 'dir'] if sorting should be done post-query
     */
    public function applySorting(
        Builder $query,
        array $orderList,
        array $allowedFields,
        array $fieldMappings = [],
        array $complexMappings = [],
        string $defaultSort = 'id',
        string $defaultDirection = 'asc'
    ): ?array {
        $sortingResult = $this->processOrderList($query, $orderList, $allowedFields, $fieldMappings, $complexMappings);

        if (! $sortingResult['hasSort'] && ! $sortingResult['sortLater']) {
            $query->orderBy($defaultSort, $defaultDirection);
        }

        return $sortingResult['sortLater'];
    }

    /**
     * Process the order list and apply sorting.
     *
     * @return array ['hasSort' => bool, 'sortLater' => array|null]
     */
    private function processOrderList(Builder $query, array $orderList, array $allowedFields, array $fieldMappings, array $complexMappings): array
    {
        $hasSort = false;
        $sortLater = null;

        if (! empty($orderList) && is_array($orderList)) {
            foreach ($orderList as $order) {
                if ($this->isValidOrder($order, $allowedFields)) {
                    $result = $this->applySortOrder($query, $order, $fieldMappings, $complexMappings);
                    $hasSort = $result !== 'post_sort';
                    if ($result === 'post_sort') {
                        $sortLater = $this->createSortLater($order);
                    }
                    break; // Apply only the first valid sort order
                }
            }
        }

        return ['hasSort' => $hasSort, 'sortLater' => $sortLater];
    }

    /**
     * Check if the order configuration is valid.
     */
    private function isValidOrder(array $order, array $allowedFields): bool
    {
        return ! empty($order['by']) && ! empty($order['in']) && in_array($order['by'], $allowedFields);
    }

    /**
     * Create the sort later configuration.
     */
    private function createSortLater(array $order): array
    {
        return ['column' => $order['by'], 'direction' => strtolower($order['in']) === 'desc' ? 'desc' : 'asc'];
    }

    /**
     * Apply a single sort order to the query.
     *
     * @param  array  $order  ['by' => 'field', 'in' => 'asc|desc']
     * @return string|null Returns 'post_sort' if sorting should be done post-query
     */
    private function applySortOrder(Builder $query, array $order, array $fieldMappings, array $complexMappings): ?string
    {
        $sortBy = $order['by'];
        $direction = strtolower($order['in']) === 'desc' ? 'desc' : 'asc';

        // Handle complex mappings that require joins or special logic
        if (isset($complexMappings[$sortBy])) {
            $handler = $complexMappings[$sortBy];
            if (method_exists($this, $handler)) {
                return $this->$handler($query, $sortBy, $direction);
            }
        }

        $column = $fieldMappings[$sortBy] ?? $sortBy;

        // Handle special cases for raw ordering (NULL values, case-insensitive, etc.)
        if ($this->requiresRawOrdering($sortBy)) {
            $this->applyRawOrdering($query, $sortBy, $column, $direction);

            return null;
        }

        $query->orderBy($column, $direction);

        return null;
    }

    /**
     * Check if a field requires raw SQL ordering.
     */
    private function requiresRawOrdering(string $field): bool
    {
        return in_array($field, ['application_status', 'agreement_status', 'application_sla']);
    }

    /**
     * Apply raw SQL ordering for special cases.
     */
    private function applyRawOrdering(Builder $query, string $field, string $column, string $direction): void
    {
        // Ensure column name contains only valid identifier characters
        if (! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new InvalidArgumentException("Invalid column name for sorting: {$column}");
        }

        switch ($field) {
            case 'application_status':
                $query->orderByRaw("LOWER({$column}) {$direction}");
                break;
            case 'agreement_status':
            case 'application_sla':
                // Handle NULL values - NULLs should appear last
                $query->orderByRaw("{$column} IS NULL ASC, {$column} {$direction}");
                break;
            default:
                $query->orderBy($column, $direction);
                break;
        }
    }

    /**
     * Apply post-query sorting to collections for fields that can't be sorted at DB level.
     *
     * @param  \Illuminate\Support\Collection  $collection
     * @param  array|null  $sortLater  ['column' => 'field', 'direction' => 'asc|desc']
     */
    public function applyPostSorting($collection, ?array $sortLater): \Illuminate\Support\Collection
    {
        if (! $sortLater) {
            return $collection;
        }

        return $collection->sortBy(function ($item) use ($sortLater) {
            $value = $item[$sortLater['column']] ?? null;

            if ($value instanceof \Carbon\Carbon) {
                return $value->timestamp;
            }

            if (is_numeric($value)) {
                return (float) $value;
            }

            return is_string($value) ? strtolower($value) : $value;
        }, SORT_REGULAR, $sortLater['direction'] === 'desc')->values();
    }
}
