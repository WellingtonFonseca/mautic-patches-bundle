<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\Performance;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Mautic\LeadBundle\Entity\LeadList;
use Mautic\LeadBundle\Segment\ContactSegmentService;
use MauticPlugin\MauticPatchesBundle\Service\IndexedLeadFields;
use MauticPlugin\MauticPatchesBundle\Service\SegmentDistinctStore;

/**
 * Everything the Performance > Segments tab and `mautic:performance:report --segments` need: what is known about every
 * published segment now (contacts, core's last_built_time, filter flags, DISTINCT), the log lines of the period, and the
 * on-demand EXPLAIN of the heaviest ones. Read-only.
 */
class SegmentPerformanceData
{
    /** How many segments "Analisar filtros" explains. */
    public const EXPLAIN_TOP = 10;

    public function __construct(
        private Connection $connection,
        private EntityManagerInterface $em,
        private PerformanceLog $log,
        private SegmentPerformanceReport $report,
        private SegmentFilterInspector $inspector,
        private SegmentDistinctStore $distinct,
        private IndexedLeadFields $indexed,
        private ContactSegmentService $segmentService,
    ) {
    }

    /**
     * @return array{passes: array<string, mixed>, rows: list<array<string, mixed>>, verdict: string}
     */
    public function report(int $hours): array
    {
        return $this->report->build($this->log->read(time() - $hours * 3600), $this->segments(), SegmentPerformanceReport::slowLimit());
    }

    /**
     * EXPLAIN of the query that finds the new members of each of the first segments of the ranking (the query the rebuild
     * runs at least twice per pass). A segment whose query cannot be built shows the error instead.
     *
     * @param list<array<string, mixed>> $rows the ranking, heaviest first
     *
     * @return array<int, array{scan: bool, rows: int, tables: list<string>, error: ?string}> segment id => result
     */
    public function explain(array $rows): array
    {
        $result = [];

        foreach (array_slice($rows, 0, self::EXPLAIN_TOP) as $row) {
            $id = (int) $row['id'];

            try {
                $segment = $this->em->find(LeadList::class, $id) ?? throw new \RuntimeException('Segment not found');
                $qb      = $this->segmentService->getNewLeadListLeadsQueryBuilder($segment, ['dateTime' => gmdate('Y-m-d H:i:s')]);
                $plan    = $this->connection->executeQuery('EXPLAIN '.$qb->getSQL(), $qb->getParameters(), $qb->getParameterTypes())->fetchAllAssociative();
                $result[$id] = SegmentFilterInspector::summarizeExplain($plan) + ['error' => null];
            } catch (\Throwable $e) {
                $result[$id] = ['scan' => false, 'rows' => 0, 'tables' => [], 'error' => mb_substr($e->getMessage(), 0, 200)];
            }
        }

        return $result;
    }

    /**
     * @return array<int, array<string, mixed>> segment id => {id, name, contacts, lastBuiltTime, lastBuiltDate, flags, distinct}
     */
    private function segments(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, name, last_built_date, last_built_time, filters FROM '.MAUTIC_TABLE_PREFIX.'lead_lists WHERE is_published = 1'
        );
        $contacts = $this->connection->fetchAllKeyValue(
            'SELECT leadlist_id, COUNT(*) FROM '.MAUTIC_TABLE_PREFIX.'lead_lists_leads WHERE manually_removed = 0 GROUP BY leadlist_id'
        );
        $leadFields = $this->connection->fetchFirstColumn('SELECT alias FROM '.MAUTIC_TABLE_PREFIX."lead_fields WHERE object = 'lead'");
        $indexed    = array_keys($this->indexed->all());
        $distinct   = $this->distinct->all();
        $out        = [];

        foreach ($rows as $row) {
            $id      = (int) $row['id'];
            $filters = json_decode((string) $row['filters'], true);

            $out[$id] = [
                'id'            => $id,
                'name'          => (string) $row['name'],
                'contacts'      => (int) ($contacts[$id] ?? 0),
                'lastBuiltTime' => null === $row['last_built_time'] ? null : (float) $row['last_built_time'],
                'lastBuiltDate' => $row['last_built_date'],
                'flags'         => $this->inspector->inspect(is_array($filters) ? $filters : [], $indexed, array_map('strval', $leadFields)),
                'distinct'      => (bool) ($distinct[$id]->enabled ?? false),
            ];
        }

        return $out;
    }
}
