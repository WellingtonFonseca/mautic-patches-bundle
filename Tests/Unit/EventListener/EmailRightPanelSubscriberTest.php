<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\EmailRightPanelSubscriber;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('area:email')]
#[Group('risk:UI')]
class EmailRightPanelSubscriberTest extends TestCase
{
    private function content(string $context): string
    {
        $event = new CustomContentEvent('some_view', $context);
        (new EmailRightPanelSubscriber())->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testSubscribesToCustomContentEvent(): void
    {
        $this->assertArrayHasKey(CoreEvents::VIEW_INJECT_CUSTOM_CONTENT, EmailRightPanelSubscriber::getSubscribedEvents());
    }

    public function testInjectsTheScriptOnPageHeaderLeftOnly(): void
    {
        $this->assertSame('<script>'.EmailRightPanelSubscriber::script().'</script>', $this->content('page.header.left'));
        $this->assertSame('', $this->content('something.else'));
    }

    public function testScriptTargetsTheEmailFormAndTheAdvancedTab(): void
    {
        $js = EmailRightPanelSubscriber::script();

        $this->assertStringContainsString('form[name=\"emailform\"]', $js);
        $this->assertStringContainsString('#advanced-container', $js);
        $this->assertStringContainsString('.col-md-3.height-auto.bdr-l', $js);
        $this->assertStringContainsString('$adv.hasClass("active")', $js);
    }
}
