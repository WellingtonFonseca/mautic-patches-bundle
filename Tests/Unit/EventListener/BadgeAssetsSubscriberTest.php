<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\BadgeAssetsSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class BadgeAssetsSubscriberTest extends TestCase
{
    public function testNothingOnOtherContexts(): void
    {
        $event = new CustomContentEvent('some_view', 'something.else');
        (new BadgeAssetsSubscriber())->injectViewCustomContent($event);

        $this->assertSame([], $event->getContent());
    }

    public function testInjectedHtmlLoadsTheCollapsibleAlertScriptAndStyle(): void
    {
        $html = BadgeAssetsSubscriber::html();

        $this->assertStringContainsString(BadgeAssetsSubscriber::ALERT_JS, $html);
        $this->assertStringContainsString(BadgeAssetsSubscriber::ALERT_CSS, $html);
        $this->assertFileExists(__DIR__.'/../../../'.BadgeAssetsSubscriber::ALERT_JS);
        $this->assertFileExists(__DIR__.'/../../../'.BadgeAssetsSubscriber::ALERT_CSS);
    }
}
