<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use Mautic\LeadBundle\Entity\DoNotContact;
use Mautic\LeadBundle\Entity\Lead;
use MauticPlugin\MauticPatchesBundle\EventListener\ContactDetailStatusSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

#[Group('area:contacts')]
#[Group('risk:UI')]
class ContactDetailStatusSubscriberTest extends TestCase
{
    /**
     * @param array<string, mixed>|null $vars null = the vars of a contact page (core passes the contact as 'lead')
     */
    private function html(string $context = 'page.header.left', ?array $vars = null): string
    {
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $event = new CustomContentEvent('some_view', $context, $vars ?? ['lead' => new Lead()]);
        $twig = $this->createMock(Environment::class);
        $twig->method('render')->willReturn('<HEAD>');
        (new ContactDetailStatusSubscriber($translator, $twig))->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    public function testTheScriptIsOnPageHeaderLeftOnly(): void
    {
        $this->assertNotSame('', $this->html());
        $this->assertSame('', $this->html('contact.name'));
    }

    public function testAHeaderWithoutAContactGetsNothing(): void
    {
        $this->assertSame('', $this->html('page.header.left', []), 'a contact list or another page also fires page.header.left');
        $this->assertSame('', $this->html('page.header.left', ['lead' => 'not a contact']));
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function titles(): iterable
    {
        yield 'record and name' => ['A-100', 'Ana', 'Souza', 'A-100 - Ana Souza'];
        yield 'record only' => ['A-100', '', '', 'A-100'];
        yield 'name only' => ['', 'Ana', 'Souza', 'Ana Souza'];
        yield 'blanks around the record' => ['  A-100  ', 'Ana', '', 'A-100 - Ana'];
        yield 'nothing' => ['', '', '', ''];
    }

    #[DataProvider('titles')]
    public function testHeadHtmlTitleFollowsTheRecordAndTheNameRules(string $record, string $first, string $last, string $expected): void
    {
        $this->assertSame($expected, $this->headVars($this->lead($record, $first, $last))['title']);
    }

    public function testHeadHtmlBlockedListHasEachDoNotContactChannelOnce(): void
    {
        $lead = $this->lead('A-1', 'Ana', 'Souza');
        foreach (['email', 'sms', 'email'] as $channel) {
            $dnc = new DoNotContact();
            $dnc->setChannel($channel);
            $lead->addDoNotContactEntry($dnc);
        }

        $this->assertSame('email,sms', $this->headVars($lead)['blocked']);
        $this->assertSame('', $this->headVars($this->lead('A-1', 'Ana', 'Souza'))['blocked']);
    }

    public function testHeadHtmlRendersTheHeaderTemplateAndReturnsItsHtml(): void
    {
        $twig = $this->createMock(Environment::class);
        $twig->expects($this->once())->method('render')->with('@MauticPatches/Contact/header.html.twig')->willReturn('<X>');

        $this->assertSame('<X>', ContactDetailStatusSubscriber::headHtml($twig, $this->lead('A-1', 'Ana', 'Souza')));
    }

    /**
     * @return array<string, mixed> the variables the header twig got
     */
    private function headVars(Lead $lead): array
    {
        $vars = [];
        $twig = $this->createMock(Environment::class);
        $twig->method('render')->willReturnCallback(static function (string $name, array $context) use (&$vars): string {
            $vars = $context;

            return '';
        });
        ContactDetailStatusSubscriber::headHtml($twig, $lead);

        return $vars;
    }

    private function lead(string $record, string $first, string $last): Lead
    {
        $lead = new Lead();
        $lead->setFirstname($first);
        $lead->setLastname($last);
        $lead->addUpdatedField('enro_academic_record', $record);

        return $lead;
    }
}
