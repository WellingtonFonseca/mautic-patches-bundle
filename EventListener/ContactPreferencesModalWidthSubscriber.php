<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Sizes the contact preferences modal (core's contactFrequency form, opened in #MauticSharedModal from the contact list row
 * and from the contact page) like the contact details modal (click on the contact name in the list, Resources/views/Contact/details.html.twig): 1100px, never wider than the screen.
 *
 * Scoped by the form's name (`lead_contact_frequency_rules`) with `:has`, so every other modal of #MauticSharedModal keeps its size.
 * Injected like CampaignEventModalWidthSubscriber (CoreEvents::VIEW_INJECT_CUSTOM_CONTENT on 'page.header.left'); `:root` wins over core's width.
 */
class ContactPreferencesModalWidthSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            CoreEvents::VIEW_INJECT_CUSTOM_CONTENT => 'injectViewCustomContent',
        ];
    }

    public function injectViewCustomContent(CustomContentEvent $customContentEvent): void
    {
        if ('page.header.left' !== $customContentEvent->getContext()) {
            return;
        }

        $customContentEvent->addContent('<style>:root .modal-dialog:has(form[name="lead_contact_frequency_rules"]){width:1100px;max-width:95vw}</style>');
    }
}
