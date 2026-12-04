<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\Service\CalendarWait;

use MauticPlugin\MauticPatchesBundle\Service\CalendarWait\CalendarWaitDateResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The next moment of the "When" rule, counted from the arrival of the contact, at 00:00 of the system time zone.
 */
#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:CRITICO')]
class CalendarWaitDateResolverTest extends TestCase
{
    private function next(array $config, string $from, string $tz = 'UTC'): ?string
    {
        $date = (new CalendarWaitDateResolver($tz))->next($config, new \DateTimeImmutable($from, new \DateTimeZone('UTC')));

        return $date?->format('Y-m-d H:i:s');
    }

    /**
     * @return array<string, array{array<string, mixed>, string, ?string}>
     */
    public static function monthDayProvider(): array
    {
        return [
            'later this month'                   => [['mode' => 'monthday', 'day' => 20], '2026-03-10 12:00:00', '2026-03-20 00:00:00'],
            'already past goes to next month'    => [['mode' => 'monthday', 'day' => 5], '2026-03-10 12:00:00', '2026-04-05 00:00:00'],
            'arrival on the day leaves now'      => [['mode' => 'monthday', 'day' => 10], '2026-03-10 12:00:00', '2026-03-10 00:00:00'],
            'day 31 in April is the 30th'        => [['mode' => 'monthday', 'day' => 31], '2026-04-10 08:00:00', '2026-04-30 00:00:00'],
            'arrival on the last day of February with day 31 leaves now'    => [['mode' => 'monthday', 'day' => 31], '2026-02-28 10:00:00', '2026-02-28 00:00:00'],
            'day 31 in a common February is 28'  => [['mode' => 'monthday', 'day' => 31], '2026-02-10 10:00:00', '2026-02-28 00:00:00'],
            'day 31 in a leap February is 29'    => [['mode' => 'monthday', 'day' => 31], '2028-02-10 10:00:00', '2028-02-29 00:00:00'],
            'december rolls into the next year'  => [['mode' => 'monthday', 'day' => 5], '2026-12-10 10:00:00', '2027-01-05 00:00:00'],
            'day 0 is broken'                    => [['mode' => 'monthday', 'day' => 0], '2026-03-10 12:00:00', null],
            'day 32 is broken'                   => [['mode' => 'monthday', 'day' => 32], '2026-03-10 12:00:00', null],
        ];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('monthDayProvider')]
    public function testMonthDay(array $config, string $from, ?string $expected): void
    {
        $this->assertSame($expected, $this->next($config, $from));
    }

    public function testDay31FollowsTheLastDayOfEachMonth(): void
    {
        $this->assertSame('2026-03-31 00:00:00', $this->next(['mode' => 'monthday', 'day' => 31], '2026-03-01 00:00:00'));
        $this->assertSame('2026-04-30 00:00:00', $this->next(['mode' => 'monthday', 'day' => 31], '2026-04-30 10:00:00'));
        $this->assertSame('2026-05-31 00:00:00', $this->next(['mode' => 'monthday', 'day' => 31], '2026-05-01 10:00:00'));
    }

    public function testWeekdayPicksTheNextMatchingDay(): void
    {
        // 2026-03-10 is a Tuesday
        $this->assertSame('2026-03-10 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [2]], '2026-03-10 12:00:00'));
        $this->assertSame('2026-03-13 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [5, 1]], '2026-03-10 12:00:00'));
        $this->assertSame('2026-03-16 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [1]], '2026-03-10 12:00:00'));
        $this->assertSame('2026-03-15 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [0]], '2026-03-10 12:00:00'));
    }

    public function testBusinessDaysMeanMondayToFriday(): void
    {
        // 2026-03-14 is a Saturday
        $this->assertSame('2026-03-16 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [-1]], '2026-03-14 12:00:00'));
        $this->assertSame('2026-03-13 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [-1]], '2026-03-13 12:00:00'));
    }

    public function testExplicitWorkingDaysWinOverBusinessDays(): void
    {
        // Only Wednesday explicit: -1 must not add Monday-Friday back (Tuesday 10 -> Wednesday 11)
        $this->assertSame('2026-03-11 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [-1, 3]], '2026-03-10 12:00:00'));
        // Saturday explicit + -1: Saturday is also valid
        $this->assertSame('2026-03-14 00:00:00', $this->next(['mode' => 'weekday', 'weekdays' => [-1, 6]], '2026-03-14 12:00:00'));
    }

    public function testTheWallTimeIsReadInTheSystemTimeZone(): void
    {
        // 2026-03-10 02:00 UTC is still 9 March 23:00 in Sao Paulo (UTC-3): day 9 is today there.
        $date = (new CalendarWaitDateResolver('America/Sao_Paulo'))->next(['mode' => 'monthday', 'day' => 9], new \DateTimeImmutable('2026-03-10 02:00:00', new \DateTimeZone('UTC')));
        $this->assertSame('2026-03-09 00:00:00 America/Sao_Paulo', $date?->format('Y-m-d H:i:s e'));
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('brokenProvider')]
    public function testABrokenSettingGivesNoDate(array $config): void
    {
        $this->assertNull($this->next($config, '2026-03-10 12:00:00'));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function brokenProvider(): array
    {
        return [
            'no mode'          => [[]],
            'fixed date mode'  => [['mode' => 'date', 'date' => '2026-12-25']],
            'weekday empty'    => [['mode' => 'weekday', 'weekdays' => []]],
            'weekday garbage'  => [['mode' => 'weekday', 'weekdays' => ['x', 9]]],
        ];
    }
}
