/*
 * The criteria of the campaign conditions "Contact fields" (lead.field_values) and "<object> field value" of Custom Objects (custom_item.<id>.fieldvalue) under the name of its node, so nobody has to open the node
 * to know what is applied: one line per criterion, "field operator value" in the labels the form shows (field label, operator label,
 * option label of a select), not the aliases. A block `.campaign-event-criteria` after `.campaign-event-content`, attached to the card
 * inside the card (the node's own yellow bar and rounded corners frame it).
 *
 * Two sources, one formatter: the builder reads Mautic.campaignBuilderCanvasEvents[id].properties (core fills it from the page and after
 * every save or clone); the Preview tab of the campaign page gets window.mauticPatchesCriteria.preview (node id => {type, properties}) from
 * CampaignNodeCriteriaSubscriber. The labels come from window.mauticPatchesCriteria.catalog (alias => label, operators, options).
 */
(function (root) {
    'use strict';

    var TYPE = 'lead.field_values';
    // the field-value condition of a Custom Object: custom_item.<object id>.fieldvalue, the criteria are the same shape (field is a custom field id or `name`)
    var CO_TYPE = /^custom_item\.(\d+)\.fieldvalue$/;
    var NO_VALUE = ['empty', '!empty'];

    // the condition node is rounded like the alerts (core gives it a 6px yellow left border and square corners; with a radius the border follows the corner like the bar of an alert)
    // the Preview's condition has no padding on the left of its text (the builder's has), so "Filtrar por" touched the bar
    var STYLE = '.list-campaign-condition{border-radius:8px}'
        + '#preview-container .list-campaign-condition .campaign-event-content{padding-left:16px}'
        + '.campaign-event-criteria{display:flex;flex-direction:column;gap:2px;padding:6px 12px 8px;font-size:14px;line-height:20px;'
        + 'background:var(--layer-01);color:var(--text-secondary);border-top:1px solid var(--border-subtle);border-radius:0 0 8px 0}'
        // every criterion is shown, none hidden behind a "+N"; a long one wraps
        + '.campaign-event-name-duplicate{display:none}'
        + '.campaign-event-criteria-line{max-width:360px;overflow-wrap:anywhere}'
        + '.campaign-event-criteria-line strong{font-weight:600;color:var(--text-primary)}';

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

    // the label of an operator: the segment filter's own, found in any field of the catalog (the Custom Objects ones are the same keys)
    function operatorLabel(operator) {
        var catalog = data().catalog || {};
        for (var alias in catalog) {
            if (catalog[alias].operators && catalog[alias].operators[operator]) { return catalog[alias].operators[operator]; }
        }

        return operator || '';
    }

    // the lines of a stored properties object: [{group, text}] (group: Contato / Empresa, as in the form's field list; for a Custom Object, its name).
    // Empty when it is not a field-value condition or has no criterion.
    function lines(type, properties) {
        if (!properties) { return []; }
        var co = CO_TYPE.exec(type || '');
        var object = co ? (data().objects || {})[co[1]] : null;
        var catalog = data().catalog || {};
        var list = [properties].concat(properties.additionalCriteria ? Object.keys(properties.additionalCriteria).map(function (k) { return properties.additionalCriteria[k]; }) : []);
        var out = [];
        list.forEach(function (c) {
            if (!c || c.field === undefined || c.field === null || c.field === '') { return; }
            var meta = co ? (object && object.fields ? object.fields[c.field] : null) : catalog[c.field];
            var field = meta ? meta.label : c.field;
            var operator = co ? operatorLabel(c.operator) : (meta && meta.operators && meta.operators[c.operator] ? meta.operators[c.operator] : (c.operator || ''));
            out.push({group: co ? (object ? object.name : '') : (meta ? meta.group || '' : ''), text: [field, operator, valueText(meta, c.operator, c.value)].filter(function (p) { return p !== ''; }).join(' ')});
        });

        return out;
    }

    // puts, replaces or removes the block of a node; returns true when it changed
    function setCriteria(node, texts) {
        var type = node ? node.querySelector('.campaign-event-type') : null;
        if (!type) { return false; }
        var block = type.querySelector(':scope > .campaign-event-criteria');
        var plain = texts.map(function (t) { return (t.group ? t.group + ' ' : '') + t.text; });
        var sig = plain.join('\n');
        if (!texts.length) { if (block) { block.remove(); return true; } return false; }
        if (block && block.getAttribute('data-lines') === sig) { return false; }
        if (!block) {
            block = node.ownerDocument.createElement('div');
            block.className = 'campaign-event-criteria';
            type.appendChild(block);
        }
        block.setAttribute('data-lines', sig);
        block.title = plain.join('\n');
        block.textContent = '';
        texts.forEach(function (text) {
            var row = node.ownerDocument.createElement('div');
            row.className = 'campaign-event-criteria-line';
            if (text.group) {
                var group = node.ownerDocument.createElement('strong');
                group.textContent = text.group;
                row.appendChild(group);
                row.appendChild(node.ownerDocument.createTextNode(' '));
            }
            row.appendChild(node.ownerDocument.createTextNode(text.text));
            block.appendChild(row);
        });

        return true;
    }

    // The icon: core knows none for this type (it falls back to the shapes) and gives the field-value condition `ri-input-field`: the same here.
    // The name badge: core fills the name with the label of the type when the user types none, so the node read "Campos de contato" twice;
    // a name that is the label is hidden, a name the user typed stays.
    function dress(node) {
        var icon = node.querySelector('.campaign-event-content i.campaign-event-icon');
        if (icon && !icon.classList.contains('ri-input-field')) {
            Array.prototype.slice.call(icon.classList).forEach(function (c) { if (/^ri-/.test(c)) { icon.classList.remove(c); } });
            icon.classList.add('ri-input-field');
        }
        var name = node.querySelector('.campaign-event-content .campaign-event-name');
        var label = name && name.previousElementSibling;
        if (name && label) { name.classList.toggle('campaign-event-name-duplicate', name.textContent.trim().replace(/^\d+\s+/, '') === label.textContent.trim()); }
    }

    // every node of the page: the builder's events (Mautic.campaignBuilderCanvasEvents) and the Preview's (data().preview)
    function apply(win) {
        var doc = win.document;
        var events = (win.Mautic && win.Mautic.campaignBuilderCanvasEvents) || {};
        var preview = data().preview || {};
        var changed = [];
        Array.prototype.forEach.call(doc.querySelectorAll('.list-campaign-condition[data-event]'), function (node) {
            var type = node.getAttribute('data-event');
            if (type !== TYPE && !CO_TYPE.test(type)) { return; }
            dress(node);
            var source = node.closest('#preview-container') ? preview[node.id] : events[node.getAttribute('data-event-id')];
            if (setCriteria(node, source && source.type === type ? lines(type, source.properties) : [])) { changed.push(node); }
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

    root.mauticPatchesCriteriaApi = {lines: lines, setCriteria: setCriteria, apply: apply, install: install, TYPE: TYPE, CO_TYPE: CO_TYPE};

    if (typeof module !== 'undefined' && module.exports) { module.exports = root.mauticPatchesCriteriaApi; }
})(typeof window !== 'undefined' ? window : this);
