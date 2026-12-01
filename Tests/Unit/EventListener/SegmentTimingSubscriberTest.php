<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Mautic\LeadBundle\Entity\LeadList;
use Mautic\LeadBundle\Event\LeadListEvent;
use Mautic\LeadBundle\Event\ListChangeEvent;
use Mautic\LeadBundle\Event\ListPreProcessListEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\SegmentTimingSubscriber;
use MauticPlugin\MauticPatchesBundle\Service\Performance\PerformanceLog;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\NullOutput;

#[Group('area:performance')]
#[Group('risk:INFRA')]
class SegmentTimingSubscriberTest extends TestCase
{
    private string $dir;
    private Configuration $config;
    private SegmentTimingSubscriber $sub;

    protected function setUp(): void
    {
        $this->dir    = sys_get_temp_dir().'/segment-timing-subscriber-test';
        array_map('unlink', glob($this->dir.'/*') ?: []);
        $this->config = new Configuration();
        $conn         = $this->createMock(Connection::class);
        $conn->method('getConfiguration')->willReturn($this->config);
        $this->sub = new SegmentTimingSubscriber($conn, new PerformanceLog($this->dir, 'segments'));
        putenv('MAUTIC_PERF_DISABLED');
    }

    protected function tearDown(): void
    {
        putenv('MAUTIC_PERF_DISABLED');
        array_map('unlink', glob($this->dir.'/*') ?: []);
    }

    private function command(string $name, array $input = []): ConsoleCommandEvent
    {
        $def = new InputDefinition([new InputOption('list-id', null, InputOption::VALUE_REQUIRED)]);

        return new ConsoleCommandEvent(new Command($name), new ArrayInput($input, $def), new NullOutput());
    }

    private function terminate(int $exit = 0): ConsoleTerminateEvent
    {
        return new ConsoleTerminateEvent(new Command(SegmentTimingSubscriber::COMMAND), new ArrayInput([]), new NullOutput(), $exit);
    }

    private function start(int $id): void
    {
        $event = $this->createMock(ListPreProcessListEvent::class);
        $event->method('getList')->willReturn(['id' => $id]);
        $this->sub->onSegmentStart($event);
    }

    private function saved(int $id, string $name): void
    {
        $list = $this->createMock(LeadList::class);
        $list->method('getId')->willReturn($id);
        $list->method('getName')->willReturn($name);
        $event = $this->createMock(LeadListEvent::class);
        $event->method('getList')->willReturn($list);
        $this->sub->onSegmentSaved($event);
    }

    /** @return list<array<string, mixed>> */
    private function lines(): array
    {
        $out = [];
        foreach (glob($this->dir.'/segments-*.log') ?: [] as $file) {
            foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
                $out[] = json_decode($line, true);
            }
        }

        return $out;
    }

    public function testCronPassWritesOneLinePerSegmentAndOnePassLine(): void
    {
        $this->sub->onCommand($this->command(SegmentTimingSubscriber::COMMAND));
        $this->start(4);
        $this->saved(4, 'Seg four');
        $this->start(5);
        $this->sub->onTerminate($this->terminate());

        $lines = $this->lines();
        $this->assertCount(3, $lines);
        $this->assertSame(['seg', 4, 'Seg four', 'cron'], [$lines[0]['k'], $lines[0]['id'], $lines[0]['name'], $lines[0]['src']]);
        $this->assertSame(['seg', 5, '#5'], [$lines[1]['k'], $lines[1]['id'], $lines[1]['name']]);
        $this->assertSame(['pass', 2, true, 'cron'], [$lines[2]['k'], $lines[2]['n'], $lines[2]['ok'], $lines[2]['src']]);
    }

    public function testSqlLoggerIsAlwaysPutBack(): void
    {
        $this->sub->onCommand($this->command(SegmentTimingSubscriber::COMMAND));
        $this->assertNull($this->config->getSQLLogger());
        $this->start(1);
        $this->assertNotNull($this->config->getSQLLogger());
        $this->start(2);
        $this->sub->onTerminate($this->terminate(1));

        $this->assertNull($this->config->getSQLLogger());
        $this->assertFalse(end($this->lines())['ok']);
    }

    public function testListIdMeansTheUpdateButton(): void
    {
        $this->sub->onCommand($this->command(SegmentTimingSubscriber::COMMAND, ['--list-id' => '7']));
        $this->start(7);
        $this->sub->onTerminate($this->terminate());

        $this->assertSame('button', $this->lines()[0]['src']);
    }

    public function testAddedAndRemovedContactsAreCountedPerSegment(): void
    {
        $this->sub->onCommand($this->command(SegmentTimingSubscriber::COMMAND));
        $this->start(1);
        foreach ([[true, [1, 2, 3]], [false, [4]], [true, [5]]] as [$added, $leads]) {
            $event = $this->createMock(ListChangeEvent::class);
            $event->method('wasAdded')->willReturn($added);
            $event->method('getLeads')->willReturn($leads);
            $this->sub->onBatchChange($event);
        }
        $this->sub->onTerminate($this->terminate());

        $this->assertSame([4, 1], [$this->lines()[0]['add'], $this->lines()[0]['rem']]);
    }

    public function testOtherCommandsAndDisabledSwitchWriteNothing(): void
    {
        $this->sub->onCommand($this->command('mautic:emails:send'));
        $this->start(1);
        $this->sub->onTerminate($this->terminate());
        $this->assertSame([], $this->lines());
        $this->assertNull($this->config->getSQLLogger());

        putenv('MAUTIC_PERF_DISABLED=1');
        $this->sub->onCommand($this->command(SegmentTimingSubscriber::COMMAND));
        $this->start(1);
        $this->sub->onTerminate($this->terminate());
        $this->assertSame([], $this->lines());
    }

    public function testRunThatRebuiltNothingIsNotAPass(): void
    {
        $this->sub->onCommand($this->command(SegmentTimingSubscriber::COMMAND));
        $this->sub->onTerminate($this->terminate());

        $this->assertSame([], $this->lines());
    }
}
