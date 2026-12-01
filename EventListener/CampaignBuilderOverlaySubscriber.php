<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\EventListener;

use Mautic\CampaignBundle\Entity\Campaign;
use Mautic\CoreBundle\CoreEvents;
use Mautic\CoreBundle\Event\CustomContentEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Fixes a Mautic core bug in the Campaign Builder: clicking "Locate" on a
 * Jump to Event action shows a full-canvas overlay (#EventJumpOverlay) to
 * spotlight the source and target nodes, but the overlay has no click
 * handler of its own — the only way to dismiss it is clicking the exact
 * same "Locate" link again, so any other click on the canvas is silently
 * swallowed by the overlay in the meantime. This adds a red floating
 * "Close" button (fixed, bottom centre, only while the overlay shows) that
 * is the only way to hide it; a click on the overlay does nothing.
 *
 * The overlay is moved inside #CampaignCanvas: the zoom's transform makes the
 * canvas a stacking context, so core's z-index 2010 on the target node only
 * counted inside it and the sibling overlay (z 2000) covered the node.
 *
 * Injected the same way N8nDispatchBundle's AssetInjectionSubscriber does
 * (CoreEvents::VIEW_INJECT_CUSTOM_CONTENT on 'page.header.left', a context
 * rendered on every admin page) — harmless elsewhere, since the selector
 * only matches an element that exists on the campaign builder page.
 *
 * Mautic.highlightJumpTarget (campaign.js) stores its toggle state as a
 * jQuery .data('highlighted') flag on the source event's inner
 * .campaign-event-type div (the click target's parent().parent()), and
 * bumps that same element's z-index to 2010 — separately from the jump
 * target, whose outer .list-campaign-event wrapper is what gets bumped
 * instead. Only resetting z-index on click (an earlier version of this
 * fix) left that .data('highlighted') flag stuck at true, so the *next*
 * "Locate" click re-entered the "already highlighted" branch and quietly
 * turned itself off again — needing a second click to actually reopen the
 * overlay. Resetting both elements' z-index and the flag together keeps
 * this click in sync with what core's own toggle-off does.
 */
class CampaignBuilderOverlaySubscriber implements EventSubscriberInterface
{
    public function __construct(private TranslatorInterface $translator)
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
        if ('tabs.content' === $customContentEvent->getContext()) {
            $this->injectPreviewTargets($customContentEvent);

            return;
        }

        if ('page.header.left' !== $customContentEvent->getContext()) {
            return;
        }

        $js = <<<'JS'
(function () {
  if (window.mauticPatchesJumpClose) { return; }
  window.mauticPatchesJumpClose = true;
  var label = LABEL;
  var locateLabel = LOCATE;
  var css = document.createElement("style");
  css.textContent = "#mautic-patches-jump-close{position:fixed;bottom:96px;left:50%;transform:translateX(-50%);z-index:3000;cursor:pointer}#preview-container .campaign-event-buttons>a:not(.patches-locate-badge){display:none}";
  document.head.appendChild(css);
  var button = document.createElement("a");
  button.href = "javascript:void(0);";
  button.id = "mautic-patches-jump-close";
  button.className = "mp-badge badge-red badge-icon badge-lg badge-open";
  button.title = label;
  button.setAttribute("aria-label", label);
  button.style.display = "none";
  button.innerHTML = "<i class=\"ri-close-line\" aria-hidden=\"true\"></i>";
  var text = document.createElement("span");
  text.className = "badge-text";
  text.textContent = label;
  button.appendChild(text);
  document.body.appendChild(button);
  function ensureOverlay() {
    var canvas = document.getElementById("CampaignCanvas");
    if (canvas && !document.getElementById("EventJumpOverlay")) {
      var overlay = document.createElement("div");
      overlay.id = "EventJumpOverlay";
      canvas.appendChild(overlay);
    }
  }
  // core replaces .campaign-event-content when a node is edited: the link is looked up again each time
  function jumpLink(node) {
    var link = node.querySelector("a[data-jump-target]");
    var known = window.mauticPatchesJumps || {};
    var content = node.querySelector(".campaign-event-content");
    if (!link && content && known[node.id]) {
      // the Preview has no Localizar link of its own: a hidden one lets core's highlightJumpTarget work the same way
      link = document.createElement("a");
      link.setAttribute("data-jump-target", known[node.id]);
      link.style.display = "none";
      content.appendChild(link);
    }
    return link;
  }
  function locateBadge(buttons) {
    var badge = document.createElement("a");
    badge.href = "javascript:void(0);";
    badge.className = "btn btn-secondary btn-icon btn-nospin btn-locate patches-node-badge patches-locate-badge";
    badge.setAttribute("aria-label", locateLabel);
    badge.innerHTML = "<i class=\"ri-map-pin-2-line\"></i>";
    var text = document.createElement("span");
    text.className = "patches-node-badge__text";
    text.textContent = locateLabel;
    badge.appendChild(text);
    badge.addEventListener("mouseenter", function () { badge.style.width = (29 + text.scrollWidth + 4) + "px"; });
    badge.addEventListener("mouseleave", function () { badge.style.width = ""; });
    badge.addEventListener("click", function (event) { event.preventDefault(); var node = badge.closest(".list-campaign-event"); var link = node && jumpLink(node); if (!link) { return; } ensureOverlay(); Mautic.highlightJumpTarget(event, link); sync(); });
    buttons.insertBefore(badge, buttons.firstChild);
  }
  function nameJumps() {
    var jumps = document.querySelectorAll(".list-campaign-event[data-event=\"campaign.jump_to_event\"]");
    for (var i = 0; i < jumps.length; i++) {
      var node = jumps[i];
      var content = node.querySelector(".campaign-event-content");
      var name = node.querySelector(".campaign-event-name");
      var type = node.querySelector(".campaign-event-content .fs-18");
      if (!content || !name || !type) { continue; }
      var link = jumpLink(node);
      if (!link) { continue; }
      if (!name.parentNode.classList.contains("fd-column")) {
        var box = document.createElement("div");
        box.className = "d-flex fd-column ai-start patches-jump-names";
        name.parentNode.insertBefore(box, type);
        box.appendChild(type);
        box.appendChild(name);
        name.className = "campaign-event-name ellipsis";
      }
      var buttons = node.querySelector(".campaign-event-buttons");
      if (!buttons && node.closest("#preview-container")) {
        buttons = document.createElement("div");
        buttons.className = "campaign-event-buttons hide";
        node.appendChild(buttons);
      }
      if (buttons) {
        if (!buttons.querySelector(".patches-locate-badge")) { locateBadge(buttons); }
        link.style.display = "none";
      }
      var target = document.querySelector("#CampaignEvent_" + link.getAttribute("data-jump-target") + " .campaign-event-name");
      var text = target ? target.textContent.trim() : "";
      if (text && name.textContent !== text) { name.textContent = text; }
    }
  }
  function sync() {
    nameJumps();
    var overlay = document.getElementById("EventJumpOverlay");
    var canvas = document.getElementById("CampaignCanvas");
    if (overlay && canvas && overlay.parentNode !== canvas) { canvas.appendChild(overlay); }
    button.style.display = overlay && overlay.style.display === "block" && overlay.getClientRects().length ? "" : "none";
    place();
  }
  // under the row of zoom buttons (same right edge); without them the badge keeps its place at the bottom centre
  function place() {
    if (button.style.display === "none") { return; }
    var groups = document.querySelectorAll(".mautic-patches-zoom");
    var zoom = null;
    for (var i = 0; i < groups.length; i++) { if (groups[i].getClientRects().length) { zoom = groups[i]; } }
    if (!zoom) { button.style.top = button.style.left = button.style.right = button.style.bottom = button.style.transform = ""; return; }
    var rect = zoom.getBoundingClientRect();
    button.style.top = (rect.bottom + 8) + "px";
    button.style.left = "auto";
    button.style.right = (document.documentElement.clientWidth - rect.right) + "px";
    button.style.bottom = "auto";
    button.style.transform = "none";
  }
  window.addEventListener("resize", place);
  window.addEventListener("scroll", place, true);
  button.addEventListener("click", function () {
    mQuery("#EventJumpOverlay").hide();
    mQuery(".campaign-event-type").data("highlighted", false).css("z-index", 1010);
    mQuery(".list-campaign-event").css("z-index", 1010);
    sync();
  });
  document.addEventListener("click", function () { setTimeout(sync, 0); }, true);
  // the Preview has no hover script (the builder has): its node shows the badge column while the mouse is over it
  function previewHover(event) {
    var node = event.target.closest && event.target.closest("#preview-container .list-campaign-event");
    var buttons = node && node.querySelector(".campaign-event-buttons");
    if (buttons && node.getAttribute("data-event") === "campaign.jump_to_event") { buttons.classList.toggle("hide", event.type === "mouseout" && !(node.contains(event.relatedTarget))); }
  }
  document.addEventListener("mouseover", previewHover);
  document.addEventListener("mouseout", previewHover);
  new MutationObserver(sync).observe(document.body, {childList: true, subtree: true});
  sync();
})();
JS;
        $label = json_encode($this->translator->trans('mautic.patches.campaign.jump_close'), JSON_UNESCAPED_UNICODE);
        $locate = json_encode(trim($this->translator->trans('mautic.campaign.locate')), JSON_UNESCAPED_UNICODE);

        $customContentEvent->addContent('<script>'.str_replace(['LABEL', 'LOCATE'], [$label, $locate], $js).'</script>');
    }

    /**
     * The Preview tab of the campaign page has no event data, so the target of each Jump to Event node goes along as
     * window.mauticPatchesJumps (node id => target id); sent even when empty, to replace what a previous campaign left.
     */
    private function injectPreviewTargets(CustomContentEvent $customContentEvent): void
    {
        $campaign = $customContentEvent->getVars()['campaign'] ?? null;
        if (!$campaign instanceof Campaign) {
            return;
        }

        $targets = [];
        foreach ($campaign->getEvents() as $event) {
            if ('campaign.jump_to_event' === $event->getType() && !empty($event->getProperties()['jumpToEvent'])) {
                $targets['CampaignEvent_'.$event->getId()] = (string) $event->getProperties()['jumpToEvent'];
            }
        }

        $customContentEvent->addContent('<script>window.mauticPatchesJumps='.json_encode((object) $targets).';</script>');
    }
}
