<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\CalendarWait;

/**
 * The date of the campaign action "When" (patches.wait_calendar): the NEXT moment that matches its rule, counted from the moment the contact
 * reaches the node (an arrival exactly at that moment is that moment). Pure: no database, no contact field.
 *
 * Modes: monthday (day 1-31 + time; a month without that day uses its LAST day, worked out for each month, so after 28 February comes 31
 * March), weekday (one or more weekdays, 0 Sunday .. 6 Saturday, + time) and date (a fixed date + time; a past one is returned as it is and
 * the scheduler turns it into "now"). A broken setting gives null (the contact leaves now, as a broken Wait does).
 *
 * The wall time is read in the SYSTEM time zone (mautic.default_timezone), not the contact's. A time zone per contact (leads.timezone,
 * with this one as the fallback) can come later: only $this->timezone would change to a per-call zone.
 */
class CalendarWaitDateResolver
{
    public function __construct(private string $timezone = 'UTC')
    {
    }

    /**
     * @param array<string, mixed> $config the "properties" of the event
     */
    public function next(array $config, \DateTimeImmutable $from): ?\DateTimeImmutable
    {
        $time = $this->time((string) ($config['time'] ?? ''));
        if (null === $time) {
            return null;
        }

        $local = $from->setTimezone(new \DateTimeZone($this->timezone));

        return match ($config['mode'] ?? null) {
            'monthday' => $this->monthDay($config, $local, $time),
            'weekday'  => $this->weekDay($config, $local, $time),
            'date'     => $this->fixedDate($config, $local, $time),
            default    => null,
        };
    }

    /**
     * @param array<string, mixed> $config
     * @param array{int, int}      $time
     */
    private function monthDay(array $config, \DateTimeImmutable $local, array $time): ?\DateTimeImmutable
    {
        $day = (int) ($config['day'] ?? 0);
        if ($day < 1 || $day > 31) {
            return null;
        }

        for ($add = 0; $add <= 1; ++$add) {
            $first     = $local->setDate((int) $local->format('Y'), (int) $local->format('n') + $add, 1);
            $candidate = $first->setDate((int) $first->format('Y'), (int) $first->format('n'), min($day, (int) $first->format('t')))->setTime($time[0], $time[1]);
            if ($candidate >= $local) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $config
     * @param array{int, int}      $time
     */
    private function weekDay(array $config, \DateTimeImmutable $local, array $time): ?\DateTimeImmutable
    {
        $days = array_map('intval', array_filter((array) ($config['weekdays'] ?? []), 'is_numeric'));
        $days = array_values(array_intersect($days, range(0, 6)));
        if ([] === $days) {
            return null;
        }

        for ($add = 0; $add <= 7; ++$add) {
            $day = $local->setDate((int) $local->format('Y'), (int) $local->format('n'), (int) $local->format('j') + $add);
            if (!in_array((int) $day->format('w'), $days, true)) {
                continue;
            }
            $candidate = $day->setTime($time[0], $time[1]);
            if ($candidate >= $local) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $config
     * @param array{int, int}      $time
     */
    private function fixedDate(array $config, \DateTimeImmutable $local, array $time): ?\DateTimeImmutable
    {
        if (1 !== preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) ($config['date'] ?? ''), $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return $local->setDate((int) $m[1], (int) $m[2], (int) $m[3])->setTime($time[0], $time[1]);
    }

    /**
     * @return array{int, int}|null
     */
    private function time(string $time): ?array
    {
        return 1 === preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $time, $m) ? [(int) $m[1], (int) $m[2]] : null;
    }
}
