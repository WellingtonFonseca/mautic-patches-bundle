<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\DarkThemeButtonSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class DarkThemeButtonSubscriberTest extends TestCase
{
    private function css(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new DarkThemeButtonSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testNothingIsInjectedOnOtherContexts(): void
    {
        $this->assertSame('', $this->css('page.header.right'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function states(): array
    {
        return ['hover' => [':hover'], 'active' => [':active'], 'focus' => [':focus']];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function otherThemes(): array
    {
        return ['light' => ['light'], 'solarized light' => ['solarized-light'], 'solarized dark' => ['solarized-dark'], 'freire' => ['freire']];
    }
}
