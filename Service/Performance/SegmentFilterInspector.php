<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\Performance;

/**
 * Reads the filters stored in a segment and says what is expensive about them, without running anything. Pure.
 *
 * flags: behaviour = a filter on what the contact did (email, page, form events: big event tables); unindexed = contact
 * fields filtered that are not the first column of an index of the leads table (a full scan of leads); wildcard = fields
 * filtered with contains / ends with / like / regexp (no index can help).
 */
class SegmentFilterInspector
{
    private const WILDCARD_OPERATORS = ['contains', '!contains', 'endsWith', 'like', '!like', 'regexp', '!regexp'];

    /**
     * @param array<int, array<string, mixed>> $filters       LeadList::getFilters()
     * @param list<string>                     $indexedFields aliases of the contact fields with an index (IndexedLeadFields)
     * @param list<string>                     $leadFields    aliases of every custom contact field
     *
     * @return array{behaviour: bool, unindexed: list<string>, wildcard: list<string>}
     */
    public function inspect(array $filters, array $indexedFields, array $leadFields): array
    {
        $flags = ['behaviour' => false, 'unindexed' => [], 'wildcard' => []];

        foreach ($filters as $filter) {
            $object   = (string) ($filter['object'] ?? 'lead');
            $field    = (string) ($filter['field'] ?? '');
            $operator = (string) ($filter['operator'] ?? '');

            if ('behaviors' === $object) {
                $flags['behaviour'] = true;
                continue;
            }

            if ('lead' !== $object || '' === $field) {
                continue;
            }

            if (in_array($field, $leadFields, true) && !in_array($field, $indexedFields, true)) {
                $flags['unindexed'][] = $field;
            }

            if (in_array($operator, self::WILDCARD_OPERATORS, true)) {
                $flags['wildcard'][] = $field;
            }
        }

        $flags['unindexed'] = array_values(array_unique($flags['unindexed']));
        $flags['wildcard']  = array_values(array_unique($flags['wildcard']));

        return $flags;
    }

    /**
     * Whether an EXPLAIN row set shows a full scan of a big table.
     *
     * @param list<array<string, mixed>> $rows EXPLAIN output
     *
     * @return array{scan: bool, rows: int, tables: list<string>}
     */
    public static function summarizeExplain(array $rows): array
    {
        $scan   = false;
        $max    = 0;
        $tables = [];

        foreach ($rows as $row) {
            $examined = (int) ($row['rows'] ?? 0);
            $max      = max($max, $examined);

            if ('ALL' === ($row['type'] ?? '') && $examined > 1000) {
                $scan     = true;
                $tables[] = (string) ($row['table'] ?? '?');
            }
        }

        return ['scan' => $scan, 'rows' => $max, 'tables' => array_values(array_unique($tables))];
    }
}
