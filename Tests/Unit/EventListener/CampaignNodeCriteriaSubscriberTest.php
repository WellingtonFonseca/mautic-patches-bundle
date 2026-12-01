<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Tests\Unit\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Mautic\CampaignBundle\Entity\Campaign;
use Mautic\CampaignBundle\Entity\Event;
use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\EventListener\CampaignNodeCriteriaSubscriber;
use MauticPlugin\MauticPatchesBundle\EventListener\ContactFieldsConditionSubscriber;
use MauticPlugin\MauticPatchesBundle\Service\ContactFields\ContactFieldsCatalog;
use MauticPlugin\MauticPatchesBundle\Service\ContactFields\CustomObjectCriteriaCatalog;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Group('area:campaign')]
#[Group('risk:UI')]
#[Group('risk:DADOS')]
class CampaignNodeCriteriaSubscriberTest extends TestCase
{
    private function subscriber(?Request $request): CampaignNodeCriteriaSubscriber
    {
        $catalog = $this->createMock(ContactFieldsCatalog::class);
        $catalog->method('fields')->willReturn(['city' => ['object' => 'lead', 'label' => 'Cidade', 'operators' => ['eq' => 'igual a'], 'options' => []]]);
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findAll')->willReturn([]);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);
        $objects = new CustomObjectCriteriaCatalog($em, $this->createMock(TranslatorInterface::class));
        $stack   = new RequestStack();
        if (null !== $request) {
            $stack->push($request);
        }
        $translator = $this->createMock(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $key): string => 'T:'.$key);

        return new CampaignNodeCriteriaSubscriber($catalog, $objects, $stack, $translator);
    }

    private function builder(string $action, string $route = 'mautic_campaign_action'): Request
    {
        return new Request([], [], ['_route' => $route, 'objectAction' => $action]);
    }

    private function content(CampaignNodeCriteriaSubscriber $subscriber, string $context, array $vars = []): string
    {
        $event = new CustomContentEvent('some_view', $context, $vars);
        $subscriber->injectViewCustomContent($event);

        return implode('', $event->getContent());
    }

    private function campaign(array $events): Campaign
    {
        $campaign = new Campaign();
        foreach ($events as $id => [$type, $properties]) {
            $event = new Event();
            $event->setType($type);
            $event->setProperties($properties);
            $event->setCampaign($campaign);
            (new \ReflectionProperty(Event::class, 'id'))->setValue($event, $id);
            $campaign->addEvent($id, $event);
        }

        return $campaign;
    }

    /** @return array<int, array{string}> */
    public static function builderActions(): array
    {
        return [['new'], ['edit'], ['clone']];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('builderActions')]
    public function testBuilderPagesGetTheScriptWithTheCatalog(string $action): void
    {
        $out = $this->content($this->subscriber($this->builder($action)), 'page.header.left');

        $this->assertStringStartsWith('<script>window.mauticPatchesCriteria=', $out);
        $this->assertStringContainsString('"city":{"group":"T:mautic.patches.condition.contact_fields.group.lead","label":"Cidade"', $out);
        $this->assertStringContainsString('preview:{}', $out);
    }

    public function testOtherPagesGetNothing(): void
    {
        $this->assertSame('', $this->content($this->subscriber($this->builder('view')), 'page.header.left'));
        $this->assertSame('', $this->content($this->subscriber($this->builder('edit', 'mautic_segment_action')), 'page.header.left'));
        $this->assertSame('', $this->content($this->subscriber(null), 'page.header.left'));
        $this->assertSame('', $this->content($this->subscriber($this->builder('edit')), 'something.else'));
    }

    public function testTheCampaignPageSendsTheStoredPropertiesOfItsConditions(): void
    {
        $campaign = $this->campaign([
            5 => [ContactFieldsConditionSubscriber::TYPE, ['field' => 'city', 'operator' => 'eq', 'value' => 'Recife']],
            6 => ['custom_item.7.fieldvalue', ['field' => '12', 'operator' => 'eq', 'value' => 'paid']],
            7 => ['email.send', ['email' => 3]],
        ]);

        $out = $this->content($this->subscriber(null), 'tabs.content', ['campaign' => $campaign]);

        $this->assertStringContainsString('"CampaignEvent_5":{"type":"'.ContactFieldsConditionSubscriber::TYPE.'","properties":{"field":"city","operator":"eq","value":"Recife"}}', $out);
        $this->assertStringContainsString('"CampaignEvent_6":{"type":"custom_item.7.fieldvalue"', $out);
        $this->assertStringNotContainsString('CampaignEvent_7', $out);
    }

    public function testACampaignWithoutSuchAConditionClearsWhatTheLastOneLeft(): void
    {
        $campaign = $this->campaign([7 => ['email.send', ['email' => 3]]]);

        $out = $this->content($this->subscriber(null), 'tabs.content', ['campaign' => $campaign]);

        $this->assertStringContainsString('window.mauticPatchesCriteria={catalog:{},objects:{},preview:{}}', $out);
    }

    public function testNoCampaignInTheTabsMeansNoScript(): void
    {
        $this->assertSame('', $this->content($this->subscriber(null), 'tabs.content', []));
    }

    public function testAValueWithMarkupCannotCloseTheScriptTag(): void
    {
        $campaign = $this->campaign([5 => [ContactFieldsConditionSubscriber::TYPE, ['field' => 'city', 'operator' => 'eq', 'value' => '</script><b>&']]]);

        $out = $this->content($this->subscriber(null), 'tabs.content', ['campaign' => $campaign]);

        $this->assertSame(1, substr_count($out, '</script>'));
        $this->assertStringContainsString('</script>', $out);
    }
}
