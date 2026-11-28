<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomButtonEvent;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\CoreBundle\Twig\Helper\ButtonHelper;
use MauticPlugin\MauticPatchesBundle\Service\BadgeColor;
use MauticPlugin\MauticPatchesBundle\Service\StatusScript;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What the status subscribers of the Mautic lists (segment, campaign, user, email) have in common: the script and style on
 * 'page.header.left', the "Ativo" / "Inativo" label at the start of the name (where the list has a hook for it) and "Desativar" /
 * "Ativar" as the FIRST item of the row menu. Each list names its entity, its route, who may edit and the install function of
 * Resources/js/list-status-toggle.js. The data-* names the script reads come from key(): data-<key>-id and data-<key>-status-action.
 */
abstract class AbstractListStatusSubscriber implements EventSubscriberInterface
{
    /**
     * The badges of the Status column of the lists (segment, campaign, user, email: Resources/js/list-status-toggle.js, addStatusColumn): the status and,
     * in the campaign list the reentry one, in the segment list the global / filters / warning ones, beside it are 22px circles (`mp-badge badge-icon badge-sm`, Assets/css/badges.css) with a play / stop / reload icon; on hover one opens to the right and
     * shows the word, as the status badge of the n8n campaign card. They sit side by side in the flow of the cell; opening one widens the column and the browser lays out the table (no script). The 76px minimum of the word badge does not apply to them.
     * Only the layout of the cell is here: the look of the pill is the badge system (colors by name, `badge-green`...).
     */
    public const ICON_BADGE_STYLE = '#leadListTable td,#campaignTable td,#userTable td,table.email-list td,#leadTable td,#leadFieldTable td{white-space:nowrap}'
        .'td.col-patches-status .patches-status-box{display:flex;align-items:center;gap:6px;height:22px}';

    public function __construct(
        protected TranslatorInterface $translator,
        protected CorePermissions $security
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CoreEvents::VIEW_INJECT_CUSTOM_CONTENT => 'injectViewCustomContent',
            CoreEvents::VIEW_INJECT_CUSTOM_BUTTONS => ['injectViewButtons', 0],
        ];
    }

    /** segment, campaign, user, email: the middle of the data-<key>-id and data-<key>-status-action attributes. */
    abstract protected function key(): string;

    /** The function of mauticPatchesListStatusApi that installs the list (install, installCampaign, ...). */
    abstract protected function installFunction(): string;

    /** The CSS the list needs (its STYLE constant). */
    abstract protected function style(): string;

    /** The route of the list page, where the row menu item is added. */
    abstract protected function route(): string;

    /** Whether the item of the row is of this list's entity. */
    abstract protected function supports(mixed $item): bool;

    /** Whether the user may change the status of this item; the server checks it again, as it does for core's icon. */
    abstract protected function mayEdit(object $item): bool;

    /** The custom content hook that prints inside the name link ('segment.name'), or null when the list has none (the script makes the labels). */
    protected function nameContext(): ?string
    {
        return null;
    }

    /** More attributes of the label, already escaped, with a leading space (the segment's alias). */
    protected function labelAttributes(object $item): string
    {
        return '';
    }

    public function injectViewCustomContent(CustomContentEvent $customContentEvent): void
    {
        $context = $customContentEvent->getContext();

        if ('page.header.left' === $context) {
            $customContentEvent->addContent(StatusScript::html($this->translator, $this->style(), $this->installFunction()));

            return;
        }

        $item = $customContentEvent->getVars()['item'] ?? null;
        if (null === $item || $this->nameContext() !== $context || !$this->supports($item)) {
            return;
        }

        $published = $item->isPublished();
        $customContentEvent->addContent(sprintf(
            '<span class="mp-badge %s patches-status-label" data-%s-id="%d" data-status="%s"%s>%s</span>',
            BadgeColor::cssClass($published ? 'production' : 'failed'),
            $this->key(),
            $item->getId(),
            $published ? 'published' : 'unpublished',
            $this->labelAttributes($item),
            htmlspecialchars($this->translator->trans($published ? 'mautic.core.form.active' : 'mautic.core.form.inactive'), ENT_QUOTES)
        ));
    }

    public function injectViewButtons(CustomButtonEvent $event): void
    {
        $item = $event->getItem();

        if (!$this->supports($item)
            || ButtonHelper::LOCATION_LIST_ACTIONS !== $event->getLocation()
            || $this->route() !== $event->getRoute()
            || !$this->mayEdit($item)) {
            return;
        }

        $key       = $this->key();
        $published = $item->isPublished();
        $event->addButton(
            [
                'attr' => [
                    // not 'ajax': core would add that and navigate; the script sends the request or clicks core's icon
                    'data-toggle'                => $key.'-status',
                    'data-'.$key.'-id'            => $item->getId(),
                    'data-'.$key.'-status-action' => $published ? 'deactivate' : 'activate',
                    'href'                       => 'javascript:void(0);',
                ],
                'btnText'   => $this->translator->trans($published ? 'mautic.patches.segment.deactivate' : 'mautic.patches.segment.activate'),
                'iconClass' => $published ? 'ri-close-circle-line' : 'ri-checkbox-circle-line',
                'priority'  => 300, // first in the row menu: above Details (250), Edit and, far below, Delete
            ],
            ButtonHelper::LOCATION_LIST_ACTIONS
        );
    }
}
