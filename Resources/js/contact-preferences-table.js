/*
 * The channels table of the contact preferences modals, in the format of the History table of the n8n Dispatch details (a core
 * .table-hover table in a panel): Alterar | Preferido | Ativo | Canais | Frequência. Used by the modal of ONE contact (core's
 * form[name=lead_contact_frequency_rules]) and by the modal of the contact list header, which changes MANY contacts
 * (form[name=contact_channels], "Alterar canais"). Core's form stays the data layer: its own inputs (Ativo, the frequency fields, the
 * pause dates) are MOVED into the new cells, so core keeps posting and its handlers (togglePreferredChannel, chosen, the date picker) keep
 * working; only Alterar and the Preferido box are new.
 *  - Preferido: a box that drives core's radio (one preferred channel; checking a box unchecks the others).
 *  - Alterar: posted as contact_channels[alter][]; for ONE contact it is disabled and checked (everything is saved); for MANY contacts
 *    it starts unchecked, a change in the row checks it, and only the channels with Alterar checked are changed
 *    (ContactChannelsBatchController).
 */
(function (root) {
    'use strict';

    var doc = root.document;

    function el(tag, cls) { var e = doc.createElement(tag); if (cls) { e.className = cls; } return e; }

    function cell(row, node, cls) { var td = el('td', cls); if (node) { td.appendChild(node); } row.appendChild(td); return td; }

    function build(form, many, texts) {
        var host = form.querySelector('#channels') || form;
        var old = host.querySelector('table.table');
        if (!old || old.getAttribute('data-patches-prefs') || host.querySelector('.patches-prefs-panel')) { return; }

        var boxes = [].slice.call(old.querySelectorAll('tbody input[type=checkbox][name$="[subscribed_channels][]"]'));
        if (!boxes.length) { return; }

        var all = old.querySelector('thead input[name=check_all]') || el('input');
        all.type = 'checkbox'; all.removeAttribute('onclick'); all.removeAttribute('id'); all.className = 'patches-prefs-all';
        var panel = el('div', 'panel shd-none mb-0 patches-prefs-panel');
        var table = el('table', 'table table-hover mb-0 patches-prefs-table');
        var head = el('tr');
        ['alter', 'preferred', 'active', 'channels', 'frequency'].forEach(function (key) {
            var th = el('th', 'patches-prefs-' + key);
            if (key === 'active') { th.appendChild(all); } else { th.textContent = texts[key]; }
            head.appendChild(th);
        });
        var thead = el('thead'); thead.appendChild(head); table.appendChild(thead);
        var body = el('tbody');
        var proxies = [];
        var name = form.getAttribute('name');
        var preferredTouched = el('input'); preferredTouched.type = 'hidden'; preferredTouched.name = name + '[preferred_touched]'; preferredTouched.value = '';
        if (many) { panel.appendChild(preferredTouched); }

        boxes.forEach(function (active) {
            var ch = active.value, tr = el('tr', 'patches-prefs-row');
            var row1 = active.closest('tr'), row2 = row1.nextElementSibling;
            var label = row1.querySelector('[id="is-contactable-' + ch + '"]');
            var freqTd = row1.querySelectorAll('td')[1];
            var radio = row1.querySelector('input[type=radio]');
            var pause = row2 && row2.querySelector('[id="frequency_' + ch + '"]');

            var alter = el('input'); alter.type = 'checkbox'; alter.value = ch;
            alter.name = name + '[alter][]'; alter.className = 'patches-prefs-alter-box';
            if (many) { alter.checked = false; } else { alter.checked = true; alter.disabled = true; }
            cell(tr, alter, 'patches-prefs-alter-cell');

            var pref = el('input'); pref.type = 'checkbox'; pref.className = 'patches-prefs-pref';
            if (radio) { pref.checked = radio.checked; pref.disabled = radio.disabled; proxies.push([pref, radio]); }
            cell(tr, pref, 'patches-prefs-pref-cell');

            cell(tr, active, 'patches-prefs-active-cell');
            cell(tr, label, 'patches-prefs-channel-cell');
            var fq = cell(tr, null, 'patches-prefs-freq-cell');
            if (freqTd) { while (freqTd.firstChild) { fq.appendChild(freqTd.firstChild); } }
            if (pause) { fq.appendChild(pause); }
            if (radio) { fq.appendChild(radio); }

            function sync() { if (radio) { pref.disabled = radio.disabled; pref.checked = radio.checked; } }
            active.addEventListener('click', function () { setTimeout(sync, 0); });
            pref.addEventListener('change', function () {
                proxies.forEach(function (p) { if (p[0] !== pref) { p[0].checked = false; p[1].checked = false; } });
                if (radio) { radio.checked = pref.checked; }
            });
            if (many) {
                var touch = function (e) { if (e.target !== alter) { alter.checked = true; mark(); } };
                tr.addEventListener('change', touch);
                tr.addEventListener('input', touch);
                // chosen / the date picker fire jQuery-only events that never reach addEventListener
                if (root.jQuery) { root.jQuery(tr).on('change input dp.change', function (e) { if (e.target !== alter) { alter.checked = true; mark(); } }); }
                alter.addEventListener('change', mark);
                pref.addEventListener('change', function () { preferredTouched.value = '1'; });
            }
            function mark() { tr.classList.toggle('patches-prefs-off', !alter.checked); }
            if (many) { mark(); }
            body.appendChild(tr);
        });

        // The box of the header turns every Ativo on or off (core's own handler only knows the list header form and would also hit Alterar / Preferido).
        all.addEventListener('change', function () {
            boxes.forEach(function (box) {
                if (box.checked === all.checked) { return; }
                box.checked = all.checked;
                if (root.Mautic && root.Mautic.setPreferredChannel) { root.Mautic.setPreferredChannel(box.value); }
                box.dispatchEvent(new root.Event('change', {bubbles: true}));
                var rowEl = box.closest('tr.patches-prefs-row');
                if (rowEl && root.jQuery) { root.jQuery(rowEl).trigger('change'); }
            });
        });
        table.appendChild(body);
        panel.appendChild(table);
        old.setAttribute('data-patches-prefs', '1');
        old.style.display = 'none';
        old.parentNode.insertBefore(panel, old);
        form.classList.add('patches-prefs-on');
    }

    function scan(texts) {
        [['lead_contact_frequency_rules', false], ['contact_channels', true]].forEach(function (f) {
            var form = doc.querySelector('#MauticSharedModal form[name="' + f[0] + '"]');
            if (form) { try { build(form, f[1], texts); } catch (e) { if (root.console) { root.console.error(e); } } }
        });
    }

    root.mauticPatchesPrefsTable = {
        install: function ($, texts) {
            if (root.mauticPatchesPrefsInstalled) { return; }
            root.mauticPatchesPrefsInstalled = true;
            var run = function () { scan(texts); };
            $(doc).on('shown.bs.modal', '#MauticSharedModal', function () { run(); setTimeout(run, 300); });
            $(doc).ajaxComplete(run);
            run();
        }
    };
}(window));
