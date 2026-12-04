<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CampaignBundle\Event\CampaignBuilderEvent;
use Mautic\CampaignBundle\Event\CampaignExecutionEvent;
use Mautic\LeadBundle\Entity\Lead;
use MauticPlugin\MauticPatchesBundle\EventListener\CalendarWaitSubscriber;
use MauticPlugin\MauticPatchesBundle\Form\Type\CalendarWaitType;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign-wait')]
#[Group('area:campaign')]
#[Group('risk:CRITICO')]
class CalendarWaitSubscriberTest extends TestCase
{
    private function executionEvent(string $type): CampaignExecutionEvent
    {
        $lead = $this->createMock(Lead::class);
        $lead->method('getId')->willReturn(1);

        return new CampaignExecutionEvent(
            ['lead' => $lead, 'event' => ['type' => $type, 'properties' => []], 'eventDetails' => null, 'systemTriggered' => true, 'eventSettings' => []],
            false
        );
    }

    public function testTheActionIsRegisteredWithItsOwnFormAndNoCoreTiming(): void
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $event = new CampaignBuilderEvent($translator);
        (new CalendarWaitSubscriber())->onCampaignBuild($event);

        $action = $event->getActions()['patches.wait_calendar'] ?? null;
        $this->assertNotNull($action);
        $this->assertSame(CalendarWaitType::class, $action['formType']);
        $this->assertSame(CalendarWaitSubscriber::ON_TRIGGER, $action['eventName']);
        $this->assertTrue($action['hideTriggerMode']);
    }

    public function testWhenTheDateComesItSucceeds(): void
    {
        $event = $this->executionEvent('patches.wait_calendar');
        (new CalendarWaitSubscriber())->onTrigger($event);
        $this->assertTrue($event->getResult());
    }

    public function testOtherActionTypesAreIgnored(): void
    {
        $event = $this->executionEvent('email.send');
        (new CalendarWaitSubscriber())->onTrigger($event);
        $this->assertNotTrue($event->getResult());
    }
}
