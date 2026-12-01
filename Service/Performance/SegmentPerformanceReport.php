<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\Performance;

/**
 * Turns the segment log lines (SegmentTimingSubscriber) plus what is known about each segment (SegmentPerformanceData) into
 * the ranking of the Performance > Segments tab: one row per segment, heaviest first, with a verdict and the fix to try, and
 * the totals of the cron passes against the cron interval. Pure: no I/O.
 *
 * A segment row from outside: {id, name, contacts, lastBuiltTime (s, from core), flags (SegmentFilterInspector), distinct (bool)}.
 */
class SegmentPerformanceReport
{
    /** A segment rebuild over this many ms is slow (env MAUTIC_PERF_SEGMENT_SLOW_MS). */
    public const SLOW_MS = 5000;

    /** The cron runs mautic:segments:update every this many minutes. */
    public const CRON_MINUTES = 15;

    /** A pass longer than this share of the cron interval means passes pile up. */
    public const PASS_ALERT_SHARE = 0.8;

    /** Contacts added + removed per run from which the segment is "flipping". */
    public const BIG_CHURN = 100;

    public const HEALTHY          = 'healthy';
    public const NO_DATA          = 'no_data';
    public const PASS_LONG        = 'pass_long';
    public const SLOW_SEGMENTS    = 'slow_segments';
    public const FULL_SCAN        = 'full_scan';
    public const BEHAVIOUR_FILTER = 'behaviour_filter';
    public const DISTINCT_COST    = 'distinct_cost';
    public const BIG_CHURN_VERDICT = 'big_churn';
    public const IDLE_REBUILD     = 'idle_rebuild';
    public const SLOW_OTHER       = 'slow_other';

    public static function slowLimit(): int
    {
        $value = (int) getenv('MAUTIC_PERF_SEGMENT_SLOW_MS');

        return $value > 0 ? $value : self::SLOW_MS;
    }

    /**
     * @param list<array<string, mixed>>        $entries  log lines (k = seg | pass)
     * @param array<int, array<string, mixed>>  $segments segment id => known data
     *
     * @return array{passes: array<string, mixed>, rows: list<array<string, mixed>>, verdict: string}
     */
    public function build(array $entries, array $segments, int $slowMs = self::SLOW_MS): array
    {
        $byId = [];
        $pass = [];

        foreach ($entries as $entry) {
            if ('seg' === ($entry['k'] ?? '')) {
                $byId[(int) ($entry['id'] ?? 0)][] = $entry;
            } elseif ('pass' === ($entry['k'] ?? '') && 'cron' === ($entry['src'] ?? 'cron')) {
                $pass[] = $entry;
            }
        }

        $totalDb = array_sum(array_map(static fn (array $runs): float => array_sum(array_column($runs, 'db')), $byId));
        $rows    = [];

        foreach ($byId + array_fill_keys(array_keys($segments), []) as $id => $runs) {
            $rows[] = $this->row((int) $id, $runs, $segments[$id] ?? ['id' => $id, 'name' => $runs[0]['name'] ?? '#'.$id], $slowMs, $totalDb);
        }

        usort($rows, static fn (array $a, array $b): int => [$b['totalDb'], $b['lastMs']] <=> [$a['totalDb'], $a['lastMs']]);

        $passes = $this->passes($pass);

        return ['passes' => $passes, 'rows' => $rows, 'verdict' => $this->verdict($passes, $rows)];
    }

    /**
     * @param list<array<string, mixed>> $runs
     * @param array<string, mixed>       $info
     *
     * @return array<string, mixed>
     */
    private function row(int $id, array $runs, array $info, int $slowMs, float $totalDb): array
    {
        $count  = count($runs);
        $times  = array_map(static fn (array $r): float => (float) ($r['ms'] ?? 0), $runs);
        sort($times);
        $lastMs = $info['lastBuiltTime'] ?? null;
        $lastMs = null === $lastMs ? 0.0 : (float) $lastMs * 1000;
        $sumDb  = array_sum(array_column($runs, 'db'));
        $add    = array_sum(array_column($runs, 'add'));
        $rem    = array_sum(array_column($runs, 'rem'));

        $row = [
            'id'       => $id,
            'name'     => (string) ($info['name'] ?? '#'.$id),
            'contacts' => $info['contacts'] ?? null,
            'runs'     => $count,
            'avg'      => $count ? round(array_sum($times) / $count, 1) : 0.0,
            'p95'      => $count ? round($times[(int) max(0, ceil(0.95 * $count) - 1)], 1) : $lastMs,
            'max'      => $count ? round(end($times), 1) : $lastMs,
            'avgDb'    => $count ? round($sumDb / $count, 1) : 0.0,
            'avgQueries' => $count ? round(array_sum(array_column($runs, 'q')) / $count, 1) : 0.0,
            'avgAdd'   => $count ? round($add / $count, 1) : 0.0,
            'avgRem'   => $count ? round($rem / $count, 1) : 0.0,
            'totalDb'  => round($sumDb, 1),
            'share'    => $totalDb > 0 ? round($sumDb / $totalDb, 2) : 0.0,
            'lastMs'   => $lastMs,
            'lastBuiltDate' => $info['lastBuiltDate'] ?? null,
            'flags'    => $info['flags'] ?? ['behaviour' => false, 'unindexed' => [], 'wildcard' => []],
            'distinct' => (bool) ($info['distinct'] ?? false),
            'slow'     => $runs ? ($runs[array_key_last($runs)]['slow'] ?? []) : [],
        ];

        $row['verdict'] = $this->segmentVerdict($row, $slowMs);

        return $row;
    }

    /**
     * @param array<string, mixed> $row
     */
    public function segmentVerdict(array $row, int $slowMs = self::SLOW_MS): string
    {
        if (0 === $row['runs'] && $row['lastMs'] <= 0) {
            return self::NO_DATA;
        }

        // No log yet: core's last_built_time is the only number there is.
        if ($row['p95'] < $slowMs) {
            return self::HEALTHY;
        }

        $flags = $row['flags'];

        return match (true) {
            $flags['behaviour']                                  => self::BEHAVIOUR_FILTER,
            $flags['unindexed'] || $flags['wildcard']            => self::FULL_SCAN,
            $row['distinct']                                     => self::DISTINCT_COST,
            $row['runs'] > 0 && $row['avgAdd'] + $row['avgRem'] >= self::BIG_CHURN => self::BIG_CHURN_VERDICT,
            $row['runs'] > 0 && 0.0 === $row['avgAdd'] && 0.0 === $row['avgRem']   => self::IDLE_REBUILD,
            default                                              => self::SLOW_OTHER,
        };
    }

    /**
     * @param list<array<string, mixed>> $pass
     *
     * @return array<string, mixed>
     */
    private function passes(array $pass): array
    {
        $count = count($pass);
        $times = array_map(static fn (array $p): float => (float) ($p['ms'] ?? 0), $pass);
        $avg   = $count ? array_sum($times) / $count : 0.0;
        $max   = $count ? max($times) : 0.0;
        $limit = self::CRON_MINUTES * 60000;

        return [
            'count'     => $count,
            'avg'       => round($avg, 1),
            'max'       => round($max, 1),
            'intervalMs' => $limit,
            'avgShare'  => round($avg / $limit, 2),
            'maxShare'  => round($max / $limit, 2),
            'long'      => $count > 0 && $avg / $limit >= self::PASS_ALERT_SHARE,
        ];
    }

    /**
     * @param array<string, mixed>       $passes
     * @param list<array<string, mixed>> $rows
     */
    private function verdict(array $passes, array $rows): string
    {
        $states = array_column($rows, 'verdict');

        if ($passes['long']) {
            return self::PASS_LONG;
        }

        if (array_diff($states, [self::HEALTHY, self::NO_DATA])) {
            return self::SLOW_SEGMENTS;
        }

        return in_array(self::HEALTHY, $states, true) ? self::HEALTHY : self::NO_DATA;
    }
}
