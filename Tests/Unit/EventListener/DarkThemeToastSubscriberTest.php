<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\DarkThemeToastSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:appearance')]
#[Group('risk:UI')]
class DarkThemeToastSubscriberTest extends TestCase
{
    private function css(string $context = 'page.header.left'): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new DarkThemeToastSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testInjectsAStyleBlockOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->css());
        $this->assertSame('', $this->css('page.header.right'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function themes(): array
    {
        return ['dark' => ['dark'], 'solarized dark' => ['solarized-dark']];
    }
}
