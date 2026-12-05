<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignConnectionTrashSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('risk:UI')]
class CampaignConnectionTrashSubscriberTest extends TestCase
{
    private function content(string $context = 'page.header.left'): string
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnMap([
            ['mautic.patches.campaign.disconnect', [], null, null, 'Desconectar'],
            ['mautic.patches.campaign.connect', [], null, null, 'Conectar'],
            ['mautic.patches.campaign.builder', [], null, null, 'Construtor'],
        ]);

        $event = new CustomContentEvent('some_view', $context);
        (new CampaignConnectionTrashSubscriber($translator))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testOnlyThePageHeaderGetsTheScript(): void
    {
        $this->assertSame('', $this->content('somewhere.else'));
    }
}
