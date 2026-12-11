<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Puts a teal "Configurações" badge on top of that column and the "Distinct" block in the right column of the segment edit form (the one with Categoria, Publicado, Global, Ativo): a title
 * and the three rows (each in a `.row`, like core's rows there) of SegmentDistinctFormExtension (core's template does not list them, so form_end() renders them at the bottom).
 * The fields are the real ones, with their own errors: only their place changes.
 *
 * It acts on a page that has `#leadlist_distinct_enabled_1` and that column, once, on the first load and after every Mautic ajax page
 * load (it wraps Mautic.onPageLoad, like SegmentPrefixFieldSubscriber). Injected on 'page.header.left'.
 */
class SegmentDistinctTabSubscriber implements EventSubscriberInterface
{
    private const TITLE = 'Distinct';

    // The title is the Distinct badge of the segment details page (orange, icon "1"), open: the circle and its word, no hover animation.
    private const STYLE = '.patches-segment-distinct-title .mp-badge.badge-icon{display:flex;width:100%;justify-content:center}'
        // a long label (Visível para outros usuários) wraps in the narrow toggle column instead of being cut
        .'.col-md-3.bdr-l .col-xs-5 .control-label{white-space:normal;overflow:visible;text-overflow:clip}';

    public function __construct(private ?TranslatorInterface $translator = null)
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
        if ('page.header.left' !== $customContentEvent->getContext()) {
            return;
        }

        $customContentEvent->addContent('<style>'.self::STYLE.'</style><script>'.self::script($this->translator?->trans('mautic.patches.segment.settings') ?? 'Configurações').'</script>');
    }

    public static function script(string $settingsTitle = 'Configurações'): string
    {
        return '(function(){'
            .'if(window.mauticPatchesSegmentDistinct){return;}'
            .'window.mauticPatchesSegmentDistinct=true;'
            .'function build(){'
            .'var $on=mQuery("#leadlist_distinct_enabled_1"),$side=mQuery(".col-md-3.bdr-l > div").first();'
            .'if(!$on.length||!$side.length||$on.data("moved")){return;}'
            .'$on.data("moved",true);'
            .'var $core=$side.children(".row");'
            .'var $rows=mQuery("#leadlist_distinct_enabled_1,#leadlist_distinct_remove_empty_1,#leadlist_distinct_fields").closest(".form-group");'
            .'mQuery("<div class=\"form-group col-xs-12 patches-segment-distinct-title\"><span class=\"mp-badge badge-orange badge-icon badge-lg badge-open patches-extra-badge\"><i class=\"ri-number-1\" aria-hidden=\"true\"></i><span class=\"badge-text\">"+'.json_encode(self::TITLE).'+"</span></span></div>").appendTo($side).wrap("<div class=\"row\"></div>");'
            .'mQuery("<div class=\"row\"><div class=\"form-group col-xs-12 patches-segment-distinct-title\"><span class=\"mp-badge badge-teal badge-icon badge-lg badge-open patches-extra-badge\"><i class=\"ri-settings-3-line\" aria-hidden=\"true\"></i><span class=\"badge-text\">"+'.json_encode($settingsTitle).'+"</span></span></div></div>").prependTo($side);'
            .'$rows.each(function(){'
            .'var $r=mQuery(this),$in=$r.find("input[data-distinct-help]").first(),$row=mQuery("<div class=\"row\"></div>").appendTo($side);'
            .'if(!$in.length){$row.append($r);return;}'
            .'$r.removeClass("col-xs-12").appendTo(mQuery("<div class=\"col-xs-5\"></div>").appendTo($row));'
            .'$row.append(mQuery("<div class=\"col-xs-7\"><div class=\"alert alert-info mp-collapse-alert\"><span class=\"mp-ca-text\"></span><span class=\"mp-ca-bar\"></span></div></div>")).find(".mp-ca-text").text($in.attr("data-distinct-help"));'
            .'});'
            // the "?" tooltips of core's toggles (Visível para outros usuários, ...) go into the same alert beside the toggle
            .'$core.each(function(){'
            .'var $g=mQuery(this).children(".form-group"),$l=$g.find("label[data-toggle=tooltip]").first(),t=$l.attr("data-original-title")||$l.attr("title")||"";'
            .'if(!$l.length||!t){return;}'
            .'try{$l.tooltip("destroy");}catch(e){}'
            .'$l.removeAttr("data-toggle data-original-title title").find("i").remove();'
            .'$g.removeClass("col-xs-12").wrap("<div class=\"col-xs-5\"></div>").parent().after(mQuery("<div class=\"col-xs-7\"><div class=\"alert alert-info mp-collapse-alert\"><span class=\"mp-ca-text\"></span><span class=\"mp-ca-bar\"></span></div></div>")).next().find(".mp-ca-text").text(t);'
            .'});'
            // the side panel is half again as wide as core's col-md-3 (25% -> 37.5%); the main column gives up the same space (min-width: where core's columns sit side by side)
            .'var $col=$side.closest(".col-md-3.bdr-l");'
            .'if($col.length){'
            .'$col.addClass("patches-segment-side").prev(".col-md-9").addClass("patches-segment-main");'
            .'if(!mQuery("#patches-segment-side-width").length){'
            .'mQuery("<style id=\"patches-segment-side-width\">@media(min-width:992px){.patches-segment-side{width:37.5%}.patches-segment-main{width:62.5%}}</style>").appendTo("head");}'
            .'}'
            .'if(window.mpCollapseAlert){mpCollapseAlert.init($side[0]);}'
            .'}'
            .'var original=Mautic.onPageLoad;'
            .'Mautic.onPageLoad=function(){var result=original.apply(this,arguments);build();return result;};'
            .'mQuery(build);'
            .'})();';
    }
}
