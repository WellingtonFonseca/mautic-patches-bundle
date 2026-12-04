<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CampaignBundle\CampaignEvents;
use Mautic\CampaignBundle\Event\CampaignBuilderEvent;
use Mautic\CampaignBundle\Event\CampaignExecutionEvent;
use MauticPlugin\MauticPatchesBundle\Form\Type\CalendarWaitType;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * The campaign action "When" (patches.wait_calendar): holds the contact until the NEXT calendar moment of its rule (every day 10 at 09:00,
 * every Monday at 08:00, 25/12/2026 at 09:00), counted from the moment the contact reaches it. Like the action Wait, it does nothing when
 * its date comes (the events after it run then) and RelativeWaitScheduler gives each contact its date; this class only registers the action.
 */
class CalendarWaitSubscriber implements EventSubscriberInterface
{
    public const TYPE       = 'patches.wait_calendar';
    public const ON_TRIGGER = 'mautic.patches.on_campaign_trigger_wait_calendar';

    public static function getSubscribedEvents(): array
    {
        return [
            CampaignEvents::CAMPAIGN_ON_BUILD => ['onCampaignBuild', 0],
            self::ON_TRIGGER                  => ['onTrigger', 0],
        ];
    }

    public function onCampaignBuild(CampaignBuilderEvent $event): void
    {
        $event->addAction(self::TYPE, [
            'label'           => 'mautic.patches.wait_calendar',
            'description'     => 'mautic.patches.wait_calendar.descr',
            'formType'        => CalendarWaitType::class,
            'formTheme'       => '@MauticPatches/Campaign/wait_calendar_widget.html.twig',
            'eventName'       => self::ON_TRIGGER,
            'hideTriggerMode' => true,
        ]);
    }

    public function onTrigger(CampaignExecutionEvent $event): void
    {
        if (!$event->checkContext(self::TYPE)) {
            return;
        }

        $event->setResult(true);
    }
}
