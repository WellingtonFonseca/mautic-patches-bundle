<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\Wait;

use Mautic\CampaignBundle\Entity\Event;
use MauticPlugin\MauticPatchesBundle\EventListener\CalendarWaitSubscriber;
use MauticPlugin\MauticPatchesBundle\EventListener\RelativeWaitSubscriber;

/**
 * The campaign waits of this plugin: Wait (patches.wait_relative) and When (patches.wait_calendar). Both are stored with the immediate mode,
 * scheduled per contact by RelativeWaitScheduler and recalculable; what differs is only how the date of a contact is found.
 */
final class WaitTypes
{
    public const TYPES = [RelativeWaitSubscriber::TYPE, CalendarWaitSubscriber::TYPE];

    public static function isWait(Event $event): bool
    {
        return self::isType($event->getType());
    }

    public static function isType(?string $type): bool
    {
        return in_array($type, self::TYPES, true);
    }

    public static function isCalendar(Event $event): bool
    {
        return CalendarWaitSubscriber::TYPE === $event->getType();
    }
}
