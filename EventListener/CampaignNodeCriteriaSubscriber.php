<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CampaignBundle\Entity\Campaign;
use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\MauticPatchesBundle\Service\ContactFields\ContactFieldsCatalog;
use MauticPlugin\MauticPatchesBundle\Service\ContactFields\CustomObjectCriteriaCatalog;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The criteria of the campaign condition "Contact fields" under the name of its node, in the builder and in the Preview tab of the campaign
 * page (Resources/js/campaign-node-criteria.js). Core's node template is not touched.
 *
 * The labels (field, operators, options of a select) are the catalog of the condition's own form, left in window.mauticPatchesCriteria.catalog:
 * on the builder pages (page.header.left, the same hook as the other builder scripts) and on the campaign page when the campaign has such a
 * condition ('tabs.content', which also runs when Mautic loads the page over ajax; there the stored properties of each node are left in
 * window.mauticPatchesCriteria.preview too, as the Preview has no event data of its own). The catalog needs a web request, so it is never built
 * on other pages.
 */
class CampaignNodeCriteriaSubscriber implements EventSubscriberInterface
{
    private const BUILDER_ACTIONS = ['new', 'edit', 'clone'];
    private const FLAGS           = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;

    public function __construct(private ContactFieldsCatalog $catalog, private CustomObjectCriteriaCatalog $objects, private RequestStack $requestStack, private TranslatorInterface $translator)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CoreEvents::VIEW_INJECT_CUSTOM_CONTENT => 'injectViewCustomContent',
        ];
    }

    public function injectViewCustomContent(CustomContentEvent $customContentEvent): void
    {
        $context = $customContentEvent->getContext();

        if ('page.header.left' === $context) {
            $request = $this->requestStack->getCurrentRequest();
            if ('mautic_campaign_action' !== $request?->attributes->get('_route')
                || !in_array($request->attributes->get('objectAction'), self::BUILDER_ACTIONS, true)) {
                return;
            }

            $customContentEvent->addContent('<script>'.self::script($this->catalog(), $this->objects->objects(), []).'</script>');

            return;
        }

        if ('tabs.content' !== $context) {
            return;
        }

        $campaign = $customContentEvent->getVars()['campaign'] ?? null;
        if (!$campaign instanceof Campaign) {
            return;
        }

        $preview = [];
        foreach ($campaign->getEvents() as $event) {
            if (ContactFieldsConditionSubscriber::TYPE === $event->getType() || 1 === preg_match(CustomObjectCriteriaCatalog::TYPE_PATTERN, (string) $event->getType())) {
                $preview['CampaignEvent_'.$event->getId()] = ['type' => $event->getType(), 'properties' => $event->getProperties()];
            }
        }

        // sent even when empty: it replaces what the campaign seen before over ajax left
        $customContentEvent->addContent('<script>'.self::script([] === $preview ? [] : $this->catalog(), [] === $preview ? [] : $this->objects->objects(), $preview).'</script>');
    }

    /**
     * @return array<string, array{group: string, label: string, operators: array<string, string>, options: array<string, string>}>
     */
    private function catalog(): array
    {
        $catalog = [];
        foreach ($this->catalog->fields() as $alias => $field) {
            $catalog[$alias] = ['group' => $this->translator->trans('mautic.patches.condition.contact_fields.group.'.$field['object']), 'label' => $field['label'], 'operators' => $field['operators'], 'options' => $field['options']];
        }

        return $catalog;
    }

    /**
     * @param array<string, mixed> $catalog alias => group, label, operators, options (contact and company fields)
     * @param array<int, mixed>    $objects custom object id => name, fields (CustomObjectCriteriaCatalog)
     * @param array<string, mixed> $preview node id => type, stored properties
     */
    public static function script(array $catalog, array $objects, array $preview): string
    {
        return 'window.mauticPatchesCriteria={catalog:'.json_encode((object) $catalog, self::FLAGS).',objects:'.json_encode((object) $objects, self::FLAGS).',preview:'.json_encode((object) $preview, self::FLAGS).'};'
            .'if(!window.mauticPatchesCriteriaInstalled){'.file_get_contents(__DIR__.'/../Resources/js/campaign-node-criteria.js')
            .';mauticPatchesCriteriaApi.install(window);window.mauticPatchesCriteriaInstalled=true;}else{mauticPatchesCriteriaApi.apply(window);}';
    }
}
