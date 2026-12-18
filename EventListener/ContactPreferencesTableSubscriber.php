<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The contact preferences modals: the one of a contact (core's contactFrequency form, opened in #MauticSharedModal from the contact list
 * row and from the contact page) and the one of the list header, which changes the selected contacts ("Alterar canais", form
 * contact_channels). Both get the width of the segment details modal (round(up, (1100px + 95vw) / 2, 1px), never wider than the screen)
 * and the channels table of Resources/js/contact-preferences-table.js (Alterar | Preferido | Ativo | Canais | Frequência, the look of the
 * History table of the n8n Dispatch details). Scoped with `:has` on each form, so every other modal of #MauticSharedModal keeps its size.
 *
 * Injected like CampaignEventModalWidthSubscriber (CoreEvents::VIEW_INJECT_CUSTOM_CONTENT on 'page.header.left'); `:root` wins over core's width.
 */
class ContactPreferencesTableSubscriber implements EventSubscriberInterface
{
    private const SCRIPT = 'Resources/js/contact-preferences-table.js';

    private const FORMS = 'form[name="lead_contact_frequency_rules"],form[name="contact_channels"]';

    public function __construct(private TranslatorInterface $translator)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CoreEvents::VIEW_INJECT_CUSTOM_CONTENT => 'injectViewCustomContent',
        ];
    }

    /** The CSS: the width of the modal and the table (the space above keeps it off the tabs; the columns are narrow, the Frequência one takes the rest). */
    public static function style(): string
    {
        $width = ':root .modal-dialog:has(form[name="lead_contact_frequency_rules"]),:root .modal-dialog:has(form[name="contact_channels"])'
            .'{width:1310px;width:round(up,calc((1100px + 95vw) / 2),1px);max-width:95vw}';
        $t = ':root .patches-prefs-panel';

        return $width
            .$t.'{margin-top:15px}'
            .$t.' .patches-prefs-table{width:100%;table-layout:fixed}'
            .$t.' .patches-prefs-table :is(th,td){vertical-align:middle;overflow-wrap:anywhere}'
            .$t.' .patches-prefs-alter,'.$t.' .patches-prefs-preferred,'.$t.' .patches-prefs-active{width:96px}'
            .$t.' .patches-prefs-channels{width:150px}'
            .$t.' .patches-prefs-table :is(.patches-prefs-alter-cell,.patches-prefs-pref-cell,.patches-prefs-active-cell){text-align:left}'
            .$t.' .patches-prefs-freq-cell,'.$t.' .patches-prefs-freq-cell>div,'.$t.' .patches-prefs-freq-cell .pull-left,'.$t.' .patches-prefs-freq-cell [id^="frequency_"],'.$t.' .patches-prefs-freq-cell [id^="frequency_"]>div'
            .'{display:flex;flex-wrap:wrap;align-items:center;gap:8px;float:none;width:auto}'
            .$t.' .patches-prefs-freq-cell{display:block}'
            .$t.' .patches-prefs-freq-cell>*+*{margin-top:8px}'
            .$t.' input[type=radio]{display:none!important}'
            .$t.' input[type=checkbox]{margin:0;width:auto}'
            .$t.' label{position:static;margin:0;white-space:nowrap;float:none;width:auto}'
            .$t.' .frequency{float:none;width:70px;min-width:0}'
            .$t.' .frequency-date{float:none;width:130px;min-width:0}'
            .$t.' .frequency-select{width:130px;min-width:130px}'
            .$t.' .patches-prefs-row.patches-prefs-off>:not(.patches-prefs-alter-cell){opacity:.55}';
    }

    public function injectViewCustomContent(CustomContentEvent $customContentEvent): void
    {
        if ('page.header.left' !== $customContentEvent->getContext()) {
            return;
        }

        $texts = [
            'alter'     => $this->translator->trans('mautic.patches.prefs.alter'),
            'preferred' => $this->translator->trans('mautic.lead.preferred.channels'),
            'active'    => $this->translator->trans('mautic.core.form.active'),
            'channels'  => $this->translator->trans('mautic.lead.contact.channels'),
            'frequency' => $this->translator->trans('mautic.lead.preferred.frequency'),
        ];
        $mtime = @filemtime(dirname(__DIR__).'/'.self::SCRIPT);

        $customContentEvent->addContent(
            '<style>'.self::style().'</style>'
            .'<script src="/plugins/MauticPatchesBundle/'.self::SCRIPT.'?v='.(false !== $mtime ? $mtime : time()).'"></script>'
            .'<script>window.mauticPatchesPrefsTable&&mauticPatchesPrefsTable.install(mQuery,'.json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).');</script>'
        );
    }
}
