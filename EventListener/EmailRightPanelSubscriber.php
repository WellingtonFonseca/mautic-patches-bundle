<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * The right column of the email edit / new form (`.col-md-3.height-auto.bdr-l`) shows only while the Advanced tab is the active one
 * (the main column takes the whole width on the others), like the Detalhes tab of the segment page (SegmentDetailsTabSubscriber).
 * A save that comes back with an error inside that column opens the Advanced tab, so the error is not hidden.
 *
 * Core's template is not touched: a script, once per page (first load and after every Mautic ajax page load), acts on a page that has
 * the form `emailform` with `#advanced-container`. Injected on 'page.header.left', like the other page scripts.
 */
class EmailRightPanelSubscriber implements EventSubscriberInterface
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

        $customContentEvent->addContent('<script>'.self::script().'</script>');
    }

    public static function script(): string
    {
        return '(function(){'
            .'if(window.mauticPatchesEmailRightPanel){return;}'
            .'window.mauticPatchesEmailRightPanel=true;'
            .'function init(){'
            .'var $form=mQuery("form[name=\"emailform\"]"),$adv=mQuery("#advanced-container");'
            .'if(!$form.length||!$adv.length||$form.data("mauticPatchesRightPanel")){return;}'
            .'var $left=$form.find(".box-layout > .col-md-9").first(),$right=$left.siblings(".col-md-3.height-auto.bdr-l").first();'
            .'if(!$left.length||!$right.length){return;}'
            .'$form.data("mauticPatchesRightPanel",true);'
            .'function sync(){'
            .'var on=$adv.hasClass("active");'
            .'$right.toggle(on);$left.css("width",on?"":"100%");'
            .'window.dispatchEvent(new Event("resize"));'
            .'}'
            .'$left.on("shown.bs.tab",sync);'
            // an error inside the right column: open Advanced, so it is seen
            .'if($right.find(".has-error").length){mQuery("a[href=\"#advanced-container\"]").first().tab("show");}'
            .'sync();'
            .'}'
            .'var original=Mautic.onPageLoad;'
            .'Mautic.onPageLoad=function(){var result=original.apply(this,arguments);init();return result;};'
            .'mQuery(init);'
            .'})();';
    }
}
