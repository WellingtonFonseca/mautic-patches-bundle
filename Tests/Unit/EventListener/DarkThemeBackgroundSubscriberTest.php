<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\DarkThemeBackgroundSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class DarkThemeBackgroundSubscriberTest extends TestCase
{
    private function css(): string
    {
        $event = new CustomContentEvent('some_view', 'page.header.left');
        (new DarkThemeBackgroundSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsAStyleBlockOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->css());

        $other = new CustomContentEvent('some_view', 'something.else');
        (new DarkThemeBackgroundSubscriber())->injectViewCustomContent($other);
        $this->assertSame([], $other->getContent());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function darkThemes(): array
    {
        return ['dark' => ['dark'], 'solarized dark' => ['solarized-dark']];
    }
}
