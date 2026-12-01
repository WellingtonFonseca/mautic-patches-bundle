/*
 * The criteria of the campaign condition "Contact fields" (lead.field_values) under the name of its node, so nobody has to open the node
 * to know what is applied: one line per criterion, "field operator value" in the labels the form shows (field label, operator label,
 * option label of a select), not the aliases. A block `.campaign-event-criteria` after `.campaign-event-content`, attached to the card
 * inside the card (the node's own yellow bar and rounded corners frame it).
 *
 * Two sources, one formatter: the builder reads Mautic.campaignBuilderCanvasEvents[id].properties (core fills it from the page and after
 * every save or clone); the Preview tab of the campaign page gets window.mauticPatchesCriteria.preview (node id => properties) from
 * CampaignNodeCriteriaSubscriber. The labels come from window.mauticPatchesCriteria.catalog (alias => label, operators, options).
 */
(function (root) {
    'use strict';

    var TYPE = 'lead.field_values';
    var MAX_LINES = 5;
    var NO_VALUE = ['empty', '!empty'];

    // the condition node is rounded like the alerts (core gives it a 6px yellow left border and square corners; with a radius the border follows the corner like the bar of an alert)
    var STYLE = '.list-campaign-condition{border-radius:8px}'
        + '.campaign-event-criteria{display:flex;flex-direction:column;gap:2px;padding:6px 12px 8px;font-size:14px;line-height:20px;'
        + 'background:var(--layer-01);color:var(--text-secondary);border-top:1px solid var(--border-subtle);border-radius:0 0 8px 0}'
        + '.campaign-event-criteria-line{max-width:360px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}'
        + '.campaign-event-criteria-more{font-style:italic}';

    function data() { return root.mauticPatchesCriteria || {}; }

    function valueText(meta, operator, value) {
        if (NO_VALUE.indexOf(operator) >= 0) { return ''; }
        var options = (meta && meta.options) || {};
        var parts = Array.isArray(value) ? value : String(value === null || value === undefined ? '' : value).split(/[|]/);
        // a text value that happens to hold | is shown whole when it is not a list of options
        if (!Object.keys(options).length && !Array.isArray(value)) { parts = [String(value === null || value === undefined ? '' : value)]; }

        return parts.map(function (v) { v = String(v).trim(); return Object.prototype.hasOwnProperty.call(options, v) ? options[v] : v; })
            .filter(function (v) { return v !== ''; }).join(', ');
    }

    // the lines of a stored properties object: [text]. Empty when it is not a contact fields condition or has no criterion.
    function lines(properties) {
        if (!properties) { return []; }
        var catalog = data().catalog || {};
        var list = [properties].concat(properties.additionalCriteria ? Object.keys(properties.additionalCriteria).map(function (k) { return properties.additionalCriteria[k]; }) : []);
        var out = [];
        list.forEach(function (c) {
            if (!c || !c.field) { return; }
            var meta = catalog[c.field];
            var field = meta ? meta.label : c.field;
            var operator = meta && meta.operators && meta.operators[c.operator] ? meta.operators[c.operator] : (c.operator || '');
            out.push([field, operator, valueText(meta, c.operator, c.value)].filter(function (p) { return p !== ''; }).join(' '));
        });

        return out;
    }

    // puts, replaces or removes the block of a node; returns true when it changed
    function setCriteria(node, texts) {
        var type = node ? node.querySelector('.campaign-event-type') : null;
        if (!type) { return false; }
        var block = type.querySelector(':scope > .campaign-event-criteria');
        var sig = texts.join('\n');
        if (!texts.length) { if (block) { block.remove(); return true; } return false; }
        if (block && block.getAttribute('data-lines') === sig) { return false; }
        if (!block) {
            block = node.ownerDocument.createElement('div');
            block.className = 'campaign-event-criteria';
            type.appendChild(block);
        }
        block.setAttribute('data-lines', sig);
        block.title = texts.join('\n');
        block.textContent = '';
        texts.slice(0, MAX_LINES).forEach(function (text) {
            var row = node.ownerDocument.createElement('div');
            row.className = 'campaign-event-criteria-line';
            row.textContent = text;
            block.appendChild(row);
        });
        if (texts.length > MAX_LINES) {
            var more = node.ownerDocument.createElement('div');
            more.className = 'campaign-event-criteria-line campaign-event-criteria-more';
            more.textContent = '+' + (texts.length - MAX_LINES);
            block.appendChild(more);
        }

        return true;
    }

    // every node of the page: the builder's events (Mautic.campaignBuilderCanvasEvents) and the Preview's (data().preview)
    function apply(win) {
        var doc = win.document;
        var events = (win.Mautic && win.Mautic.campaignBuilderCanvasEvents) || {};
        var preview = data().preview || {};
        var changed = [];
        Array.prototype.forEach.call(doc.querySelectorAll('.list-campaign-event[data-event="' + TYPE + '"]'), function (node) {
            var id = node.getAttribute('data-event-id');
            var inPreview = !!node.closest('#preview-container');
            var properties = inPreview ? preview[node.id] : (events[id] && events[id].type === TYPE ? events[id].properties : null);
            if (setCriteria(node, lines(properties))) { changed.push(node); }
        });
        // the node is taller (or shorter) now: jsPlumb brings its endpoints (the dots) and lines to the new size, all nodes together on the next frame
        var instance = win.Mautic && win.Mautic.campaignBuilderInstance;
        if (changed.length && instance) {
            win.requestAnimationFrame(function () { changed.forEach(function (n) { try { instance.revalidate(n); } catch (e) { /* node gone */ } }); });
        }
    }

    function install(win) {
        var doc = win.document;
        var style = doc.createElement('style');
        style.textContent = STYLE;
        doc.head.appendChild(style);

        var timer = null;
        function later() { clearTimeout(timer); timer = setTimeout(function () { apply(win); }, 0); }

        // core stores the edited / cloned event AFTER it draws the node: once core is done the node is read again
        function patchEdit() {
            var original = win.Mautic && win.Mautic.campaignEventOnLoad;
            if (!original || original.mauticPatchesCriteria) { return; }
            var wrapped = function () { var result = original.apply(this, arguments); apply(win); return result; };
            wrapped.mauticPatchesCriteria = true;
            win.Mautic.campaignEventOnLoad = wrapped;
        }

        if (win.Mautic) {
            var onPageLoad = win.Mautic.onPageLoad;
            win.Mautic.onPageLoad = function () { patchEdit(); var result = onPageLoad.apply(this, arguments); apply(win); return result; };
        }
        patchEdit();
        apply(win);
        if (win.MutationObserver) {
            new win.MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    for (var j = 0; j < mutations[i].addedNodes.length; j++) {
                        var n = mutations[i].addedNodes[j];
                        if (n.nodeType === 1 && !n.classList.contains('campaign-event-criteria') && (n.matches('.list-campaign-event, .campaign-event-type') || n.querySelector('.list-campaign-event'))) { later(); return; }
                    }
                }
            }).observe(doc.body, {childList: true, subtree: true});
        }
    }

    root.mauticPatchesCriteriaApi = {lines: lines, setCriteria: setCriteria, apply: apply, install: install, TYPE: TYPE};

    if (typeof module !== 'undefined' && module.exports) { module.exports = root.mauticPatchesCriteriaApi; }
})(typeof window !== 'undefined' ? window : this);
