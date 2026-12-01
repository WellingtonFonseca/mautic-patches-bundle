<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Doctrine\DBAL\Connection;
use Mautic\LeadBundle\Event\LeadListEvent;
use Mautic\LeadBundle\Event\ListChangeEvent;
use Mautic\LeadBundle\Event\ListPreProcessListEvent;
use Mautic\LeadBundle\LeadEvents;
use MauticPlugin\MauticPatchesBundle\Service\Performance\PerformanceLog;
use MauticPlugin\MauticPatchesBundle\Service\Performance\SegmentPerformanceReport;
use MauticPlugin\MauticPatchesBundle\Service\Performance\QueryTimer;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Measures `mautic:segments:update` (the cron and the Update button): how long each segment takes to rebuild, how much of
 * that is SQL, how many contacts came in and went out, and the whole pass. Console only: web requests are not touched.
 *
 * A segment starts at core's LIST_PRE_PROCESS_LIST (a fresh QueryTimer wraps the connection's logger) and ends at the next
 * one, at LIST_POST_SAVE (the command saving last_built_time) or at the end of the command. The logger is always put back.
 * Lines go to the "segments" day files (PerformanceLog): {k: "seg", id, name, ms, db, q, add, rem, src, slow} and one
 * {k: "pass", ms, n, src, ok} per command run. Switch off with MAUTIC_PERF_DISABLED=1.
 */
class SegmentTimingSubscriber implements EventSubscriberInterface
{
    public const COMMAND = 'mautic:segments:update';

    /** @var array{start: float, src: string, segments: int}|null */
    private ?array $pass = null;

    /** @var array{id: int, start: float, timer: QueryTimer, add: int, rem: int}|null */
    private ?array $segment = null;

    public function __construct(private Connection $connection, private PerformanceLog $log)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConsoleEvents::COMMAND                => ['onCommand', 512],
            ConsoleEvents::TERMINATE              => ['onTerminate', -512],
            LeadEvents::LIST_PRE_PROCESS_LIST     => ['onSegmentStart', 512],
            LeadEvents::LEAD_LIST_BATCH_CHANGE    => ['onBatchChange', 0],
            LeadEvents::LIST_POST_SAVE            => ['onSegmentSaved', -512],
        ];
    }

    public function onCommand(ConsoleCommandEvent $event): void
    {
        if (self::COMMAND !== $event->getCommand()?->getName() || '1' === (string) getenv('MAUTIC_PERF_DISABLED')) {
            return;
        }

        $this->pass = [
            'start'    => microtime(true),
            // The cron has no --list-id; the Update button always has.
            'src'      => $event->getInput()->hasOption('list-id') && $event->getInput()->getOption('list-id') ? 'button' : 'cron',
            'segments' => 0,
        ];
    }

    public function onSegmentStart(ListPreProcessListEvent $event): void
    {
        if (null === $this->pass) {
            return;
        }

        $this->closeSegment();

        $list = $event->getList();
        $config = $this->connection->getConfiguration();
        $timer  = new QueryTimer($config->getSQLLogger());
        $config->setSQLLogger($timer);

        $this->segment = ['id' => (int) ($list['id'] ?? 0), 'start' => microtime(true), 'timer' => $timer, 'add' => 0, 'rem' => 0];
    }

    public function onBatchChange(ListChangeEvent $event): void
    {
        if (null === $this->segment) {
            return;
        }

        $this->segment[$event->wasAdded() ? 'add' : 'rem'] += count($event->getLeads() ?? []);
    }

    public function onSegmentSaved(LeadListEvent $event): void
    {
        if (null !== $this->segment && $this->segment['id'] === (int) $event->getList()->getId()) {
            $this->closeSegment($event->getList()->getName());
        }
    }

    public function onTerminate(ConsoleTerminateEvent $event): void
    {
        if (null === $this->pass) {
            return;
        }

        try {
            $this->closeSegment();
        } finally {
            // A run that rebuilt nothing (e.g. skipped by the segments:update lock) is not a pass: it would skew avg and pass_long.
            if ($this->pass['segments'] > 0) {
                $this->log->write([
                    't'  => time(),
                    'k'  => 'pass',
                    'ms' => round((microtime(true) - $this->pass['start']) * 1000, 1),
                    'n'  => $this->pass['segments'],
                    'src' => $this->pass['src'],
                    'ok' => 0 === $event->getExitCode(),
                ]);
            }
            $this->pass = null;
        }
    }

    /** Puts the connection's logger back and writes the segment's line. Does nothing when no segment is open. */
    private function closeSegment(?string $name = null): void
    {
        if (null === $this->segment || null === $this->pass) {
            return;
        }

        $segment       = $this->segment;
        $this->segment = null;

        // The QueryTimer keeps the logger it wrapped: that one goes back.
        $config = $this->connection->getConfiguration();
        $config->setSQLLogger($segment['timer']->next());

        $ms = (microtime(true) - $segment['start']) * 1000;
        ++$this->pass['segments'];

        $entry = [
            't'    => time(),
            'k'    => 'seg',
            'id'   => $segment['id'],
            'name' => $name ?? $this->name($segment['id']),
            'ms'   => round($ms, 1),
            'db'   => round($segment['timer']->totalMs(), 1),
            'q'    => $segment['timer']->count(),
            'add'  => $segment['add'],
            'rem'  => $segment['rem'],
            'mem'  => round(memory_get_peak_usage(true) / 1048576, 1),
            'src'  => $this->pass['src'],
        ];

        if ($ms >= SegmentPerformanceReport::slowLimit()) {
            $entry['slow'] = $segment['timer']->slowest();
        }

        $this->log->write($entry);
    }

    private function name(int $id): string
    {
        try {
            return (string) $this->connection->fetchOne('SELECT name FROM '.MAUTIC_TABLE_PREFIX.'lead_lists WHERE id = ?', [$id]);
        } catch (\Throwable) {
            return '#'.$id;
        }
    }
}
