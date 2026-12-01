<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service\Performance;

use MauticPlugin\MauticPatchesBundle\Service\Performance\SegmentPerformanceReport as R;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:performance')]
#[Group('risk:INFRA')]
class SegmentPerformanceReportTest extends TestCase
{
    private const FLAGS = ['behaviour' => false, 'unindexed' => [], 'wildcard' => []];

    /** @return array<string, mixed> */
    private function seg(int $id, array $over = []): array
    {
        return $over + ['id' => $id, 'name' => 'S'.$id, 'contacts' => 10, 'lastBuiltTime' => null, 'lastBuiltDate' => null, 'flags' => self::FLAGS, 'distinct' => false];
    }

    /** @return array<string, mixed> */
    private function line(int $id, float $ms, float $db = 0, int $add = 0, int $rem = 0): array
    {
        return ['k' => 'seg', 'id' => $id, 'ms' => $ms, 'db' => $db, 'q' => 2, 'add' => $add, 'rem' => $rem];
    }

    public function testNoLogNoCoreTimeIsNoData(): void
    {
        $out = (new R())->build([], [1 => $this->seg(1)]);

        $this->assertSame(R::NO_DATA, $out['rows'][0]['verdict']);
        $this->assertSame(R::NO_DATA, $out['verdict']);
    }

    public function testRankingIsHeaviestDbTimeFirstAndSharesAdd(): void
    {
        $entries = [$this->line(1, 100, 10), $this->line(2, 9000, 300), $this->line(2, 9000, 100)];
        $out     = (new R())->build($entries, [1 => $this->seg(1), 2 => $this->seg(2)]);

        $this->assertSame([2, 1], array_column($out['rows'], 'id'));
        $this->assertSame(400.0, $out['rows'][0]['totalDb']);
        $this->assertSame(0.98, $out['rows'][0]['share']);
        $this->assertSame(2, $out['rows'][0]['runs']);
    }

    public function testFastSegmentsAreHealthy(): void
    {
        $out = (new R())->build([$this->line(1, 200, 50)], [1 => $this->seg(1)]);

        $this->assertSame(R::HEALTHY, $out['rows'][0]['verdict']);
        $this->assertSame(R::HEALTHY, $out['verdict']);
    }

    public function testCoreLastBuiltTimeAloneJudgesWhenNoLog(): void
    {
        $out = (new R())->build([], [1 => $this->seg(1, ['lastBuiltTime' => 12.0])]);

        $this->assertSame(12000.0, $out['rows'][0]['lastMs']);
        $this->assertSame(R::SLOW_OTHER, $out['rows'][0]['verdict']);
        $this->assertSame(R::SLOW_SEGMENTS, $out['verdict']);
    }

    #[DataProvider('slowCases')]
    public function testSlowSegmentVerdictFollowsTheFlags(array $over, int $add, int $rem, string $expected): void
    {
        $out = (new R())->build([$this->line(1, 9000, 8000, $add, $rem)], [1 => $this->seg(1, $over)]);

        $this->assertSame($expected, $out['rows'][0]['verdict']);
    }

    /** @return array<string, array{0: array<string, mixed>, 1: int, 2: int, 3: string}> */
    public static function slowCases(): array
    {
        $f = ['behaviour' => false, 'unindexed' => [], 'wildcard' => []];

        return [
            'behaviour wins over everything' => [['flags' => ['behaviour' => true, 'unindexed' => ['a']] + $f, 'distinct' => true], 0, 0, R::BEHAVIOUR_FILTER],
            'unindexed field'                => [['flags' => ['unindexed' => ['a']] + $f], 0, 0, R::FULL_SCAN],
            'wildcard operator'              => [['flags' => ['wildcard' => ['a']] + $f], 0, 0, R::FULL_SCAN],
            'distinct'                       => [['distinct' => true], 0, 0, R::DISTINCT_COST],
            'big churn'                      => [[], 60, 40, R::BIG_CHURN_VERDICT],
            'idle rebuild'                   => [[], 0, 0, R::IDLE_REBUILD],
            'other'                          => [[], 5, 0, R::SLOW_OTHER],
        ];
    }

    public function testSlowThresholdIsTheGivenLimit(): void
    {
        $entries = [$this->line(1, 3000, 100)];

        $this->assertSame(R::HEALTHY, (new R())->build($entries, [1 => $this->seg(1)], 5000)['rows'][0]['verdict']);
        $this->assertNotSame(R::HEALTHY, (new R())->build($entries, [1 => $this->seg(1)], 2000)['rows'][0]['verdict']);
    }

    public function testLongCronPassOverrulesAndOnlyCronPassesCount(): void
    {
        $limit   = R::CRON_MINUTES * 60000;
        $entries = [
            ['k' => 'pass', 'src' => 'cron', 'ms' => $limit * 0.9],
            ['k' => 'pass', 'src' => 'button', 'ms' => 1.0],
            $this->line(1, 100, 10),
        ];
        $out = (new R())->build($entries, [1 => $this->seg(1)]);

        $this->assertSame(1, $out['passes']['count']);
        $this->assertTrue($out['passes']['long']);
        $this->assertSame(R::PASS_LONG, $out['verdict']);
    }

    public function testShortPassIsNotLongAndNoPassesIsSafe(): void
    {
        $out = (new R())->build([['k' => 'pass', 'ms' => 60000.0]], []);
        $this->assertFalse($out['passes']['long']);

        $empty = (new R())->build([], []);
        $this->assertSame(0, $empty['passes']['count']);
        $this->assertSame([], $empty['rows']);
        $this->assertSame(R::NO_DATA, $empty['verdict']);
    }

    public function testLoggedSegmentMissingFromPublishedListStillAppears(): void
    {
        $out = (new R())->build([$this->line(9, 100, 5) + ['name' => 'Gone']], []);

        $this->assertSame('Gone', $out['rows'][0]['name']);
    }

    public function testSlowLimitReadsEnvAndFallsBack(): void
    {
        putenv('MAUTIC_PERF_SEGMENT_SLOW_MS=1234');
        $this->assertSame(1234, R::slowLimit());
        putenv('MAUTIC_PERF_SEGMENT_SLOW_MS=abc');
        $this->assertSame(R::SLOW_MS, R::slowLimit());
        putenv('MAUTIC_PERF_SEGMENT_SLOW_MS');
        $this->assertSame(R::SLOW_MS, R::slowLimit());
    }
}
