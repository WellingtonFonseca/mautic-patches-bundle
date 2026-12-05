<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\EmailBuilderErrorModalSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:email')]
#[Group('risk:UI')]
class EmailBuilderErrorModalSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => 'mautic.core.close' === $id ? 'Fechar' : $id);

        $event = new CustomContentEvent('some_view', $context);
        (new EmailBuilderErrorModalSubscriber($translator))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testNothingIsInjectedOnOtherContexts(): void
    {
        $this->assertSame('', $this->content('page.header.right'));
    }
}
