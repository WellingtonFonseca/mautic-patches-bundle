<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\DarkThemeTableSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class DarkThemeTableSubscriberTest extends TestCase
{
    private function css(): string
    {
        $event = new CustomContentEvent('some_view', 'page.header.left');
        (new DarkThemeTableSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function darkThemes(): array
    {
        return ['dark' => ['dark'], 'solarized dark' => ['solarized-dark']];
    }

    public function testDoesNothingOnOtherContexts(): void
    {
        $event = new CustomContentEvent('some_view', 'some.other.context');
        (new DarkThemeTableSubscriber())->injectViewCustomContent($event);

        $this->assertSame([], $event->getContent());
    }
}
