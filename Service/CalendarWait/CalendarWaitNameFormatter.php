<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\CalendarWait;

use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The name of a When node ("Todo dia 10 às 09:00"), always built from its properties: the node has no name field of its own.
 */
class CalendarWaitNameFormatter
{
    public function __construct(private TranslatorInterface $translator)
    {
    }

    /**
     * @param array<string, mixed>|null $properties the "properties" of a When event
     */
    public function fromProperties(?array $properties): string
    {
        $time = (string) ($properties['time'] ?? '');

        $name = match ($properties['mode'] ?? null) {
            'monthday' => $this->translator->trans('mautic.patches.wait_calendar.name.monthday', ['%day%' => (int) ($properties['day'] ?? 0), '%time%' => $time]),
            'weekday'  => $this->translator->trans('mautic.patches.wait_calendar.name.weekday', ['%days%' => $this->weekdays((array) ($properties['weekdays'] ?? [])), '%time%' => $time]),
            'date'     => $this->translator->trans('mautic.patches.wait_calendar.name.date', ['%date%' => $this->date((string) ($properties['date'] ?? '')), '%time%' => $time]),
            default    => $this->translator->trans('mautic.patches.wait_calendar.name.unknown'),
        };

        return mb_substr($name, 0, 191);
    }

    /**
     * @param array<mixed> $weekdays
     */
    private function weekdays(array $weekdays): string
    {
        $days = array_values(array_unique(array_map('intval', array_filter($weekdays, 'is_numeric'))));
        sort($days);

        return implode(', ', array_map(fn (int $day): string => $this->translator->trans('mautic.patches.wait_calendar.weekday.'.$day), array_filter($days, static fn (int $d): bool => $d >= 0 && $d <= 6)));
    }

    private function date(string $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (false === $parsed) {
            return $date;
        }

        return $parsed->format(str_starts_with($this->translator->getLocale(), 'pt') ? 'd/m/Y' : 'Y-m-d');
    }
}
