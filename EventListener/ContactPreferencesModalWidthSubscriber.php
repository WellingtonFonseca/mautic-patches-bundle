<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Sizes the contact preferences modal (core's contactFrequency form, opened in #MauticSharedModal from the contact list row
 * and from the contact page) like the segment details modal (click on the segment name in the list): round(up, (1100px + 95vw) / 2, 1px), and lays each channel (frequency, pause from, pause to, preferred) out in one row; under 1280px the pause goes under the frequency (the row grows, no horizontal scroll), never wider than the screen.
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

        $customContentEvent->addContent('<style>:root .modal-dialog:has(form[name="lead_contact_frequency_rules"]){width:1310px;width:round(up,calc((1100px + 95vw) / 2),1px);max-width:95vw}:root form[name="lead_contact_frequency_rules"] #channels table{display:grid;grid-template-columns:auto auto max-content max-content auto;grid-auto-flow:row dense;align-items:center;column-gap:12px}:root form[name="lead_contact_frequency_rules"] #channels :is(thead,tbody,tr){display:contents}:root form[name="lead_contact_frequency_rules"] #channels :is(th,td){width:auto;border-top:0}:root form[name="lead_contact_frequency_rules"] #channels thead th:nth-child(3){grid-column:3 / 5}:root form[name="lead_contact_frequency_rules"] #channels thead th:nth-child(4){grid-column:5}:root form[name="lead_contact_frequency_rules"] #channels tbody td:nth-child(3):not([colspan]){grid-column:3}:root form[name="lead_contact_frequency_rules"] #channels tbody td:nth-child(4){grid-column:5}:root form[name="lead_contact_frequency_rules"] #channels tbody td[colspan]{grid-column:4}:root form[name="lead_contact_frequency_rules"] #channels tr[style*="border-top"] > :is(th,td):not([colspan]){display:none}:root form[name="lead_contact_frequency_rules"] #channels td > div:has(.frequency){display:flex;align-items:center;gap:8px}:root form[name="lead_contact_frequency_rules"] #channels td > div:has(.frequency) > .pull-left{display:flex;align-items:center;flex-wrap:wrap;gap:8px;float:none}:root form[name="lead_contact_frequency_rules"] #channels td > div:has(.frequency) .frequency-select{width:120px;min-width:120px}:root form[name="lead_contact_frequency_rules"] #channels div[id^="frequency_"]{display:flex;align-items:center;gap:8px;flex-wrap:wrap}:root form[name="lead_contact_frequency_rules"] #channels div[id^="frequency_"] > div{display:flex;align-items:center;flex-wrap:wrap;gap:8px;float:none}:root form[name="lead_contact_frequency_rules"] #channels div[id^="frequency_"] > div > div{float:none}:root form[name="lead_contact_frequency_rules"] #channels .frequency{float:none;width:65px;min-width:0}:root form[name="lead_contact_frequency_rules"] #channels .frequency-date{float:none;width:130px;min-width:0}:root form[name="lead_contact_frequency_rules"] #channels label{position:static;margin:0;white-space:nowrap;float:none;width:auto}:root form[name="lead_contact_frequency_rules"] #channels tbody td:nth-child(2){white-space:nowrap}@media(max-width:1279px){:root form[name="lead_contact_frequency_rules"] #channels table{grid-template-columns:auto auto minmax(0,1fr) auto}:root form[name="lead_contact_frequency_rules"] #channels thead th:nth-child(3){grid-column:3}:root form[name="lead_contact_frequency_rules"] #channels thead th:nth-child(4){grid-column:4}:root form[name="lead_contact_frequency_rules"] #channels tbody tr:not([style*="border-top"]) > :is(th,td){grid-row:span 2}:root form[name="lead_contact_frequency_rules"] #channels tbody td:nth-child(4){grid-column:4}:root form[name="lead_contact_frequency_rules"] #channels tbody td[colspan]{grid-column:3;grid-row:auto}:root form[name="lead_contact_frequency_rules"] #channels tbody tr:not([style*="border-top"]) > td:nth-child(3){grid-row:auto}}</style>');
    }
}
