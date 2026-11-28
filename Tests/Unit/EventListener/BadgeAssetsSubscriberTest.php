<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\BadgeAssetsSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class BadgeAssetsSubscriberTest extends TestCase
{
    public function testListensToTheCustomContentOfTheViews(): void
    {
        $this->assertArrayHasKey(CoreEvents::VIEW_INJECT_CUSTOM_CONTENT, BadgeAssetsSubscriber::getSubscribedEvents());
    }

    public function testTheBadgeCssAndColorMapAreOnPageHeaderLeft(): void
    {
        $event = new CustomContentEvent('some_view', 'page.header.left');
        (new BadgeAssetsSubscriber())->injectViewCustomContent($event);
        $html = implode('', $event->getContent());

        $this->assertMatchesRegularExpression('#<link rel="stylesheet" href="/plugins/MauticPatchesBundle/Assets/css/badges\.css\?v=\d+">#', $html);
        $this->assertMatchesRegularExpression('#<script src="/plugins/MauticPatchesBundle/Assets/js/badge-color\.js\?v=\d+"></script>#', $html);
    }

    public function testNothingOnOtherContexts(): void
    {
        $event = new CustomContentEvent('some_view', 'something.else');
        (new BadgeAssetsSubscriber())->injectViewCustomContent($event);

        $this->assertSame([], $event->getContent());
    }

    public function testTheFilesTheUrlsPointToExist(): void
    {
        $this->assertFileExists(dirname(__DIR__, 3).'/'.BadgeAssetsSubscriber::CSS);
        $this->assertFileExists(dirname(__DIR__, 3).'/'.BadgeAssetsSubscriber::JS);
    }

    public function testEveryColorOfTheMapHasItsClassInTheCss(): void
    {
        $css = (string) file_get_contents(dirname(__DIR__, 3).'/'.BadgeAssetsSubscriber::CSS);
        foreach (['green', 'red', 'orange', 'blue', 'purple', 'teal', 'gray', 'cool-gray'] as $color) {
            $this->assertStringContainsString('.badge-'.$color, $css, 'badge-'.$color.' has no rule');
        }
        foreach (['.mp-badge', '.badge-soft', '.badge-icon', '.badge-text', '.badge-empty', '@keyframes badge-pulse'] as $hook) {
            $this->assertStringContainsString($hook, $css);
        }
    }
}
