<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignUpdateLockSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:campaign')]
#[Group('risk:FLUXO')]
class CampaignUpdateLockSubscriberTest extends TestCase
{
    public function testAddsTheCampaignScriptAndTheStyleToThePageHeaderOnly(): void
    {
        $subscriber = new CampaignUpdateLockSubscriber();

        $other = new CustomContentEvent('v', 'content.above');
        $subscriber->injectViewCustomContent($other);
        $this->assertSame([], $other->getContent());

        $event = new CustomContentEvent('v', 'page.header.left');
        $subscriber->injectViewCustomContent($event);
        $this->assertCount(2, $event->getContent());
    }
}
