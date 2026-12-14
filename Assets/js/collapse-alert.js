/**
 * Opt-in collapsible auto-close alert (look: Assets/css/collapse-alert.css). Markup: .alert.alert-info.mp-collapse-alert > .mp-ca-text + .mp-ca-bar.
 * Closed = a fixed 55x50px box (--mp-ca-w, --mp-ca-size in the CSS); click opens it to the width of its column and the
 * height of its text; it closes alone after 2s (bar shows the time); mouse over keeps it open (bar full), mouse out counts 2s again; a click closes
 * it at once. The open height and text width are measured; re-measured when the window or the alert's column changes size.
 * window.mpCollapseAlert.init(root) is safe to call again (an alert is wired once).
 */
(function (root) {
    'use strict';

    if (root.mpCollapseAlert) { return; } // script injected twice (segment page + ajax nav)

    var DELAY = 2000;
    var all = [];

    function size(el) {
        if (!el.offsetParent) { return; }
        var wasOpen = el.classList.contains('mp-ca-open'), text = el.querySelector('.mp-ca-text');
        // open height: lay the alert out at its open width with auto height, read it, put it back
        el.style.transition = 'none';
        el.classList.add('mp-ca-open');
        el.style.height = 'auto';
        text.style.width = 'auto';
        text.style.flex = '1 1 0';
        el.style.setProperty('--mp-ca-tw', text.offsetWidth + 'px');
        text.style.width = text.style.flex = '';
        el.style.setProperty('--mp-ca-open', el.offsetHeight + 'px');
        el.classList.toggle('mp-ca-open', wasOpen);
        el.style.height = '';
        el.offsetHeight; // flush the closed layout while transitions are off
        el.style.transition = '';
    }

    function reset(el) {
        clearTimeout(el._t);
        var bar = el.querySelector('.mp-ca-bar');
        bar.style.transition = 'none';
        bar.style.width = '0';
    }

    function close(el) { el.classList.remove('mp-ca-open'); reset(el); }

    function run(el) {
        var bar = el.querySelector('.mp-ca-bar');
        reset(el);
        bar.style.width = '100%';
        bar.offsetWidth;
        bar.style.transition = 'width ' + DELAY + 'ms linear';
        bar.style.width = '0';
        el._t = setTimeout(function () { close(el); }, DELAY);
    }

    function hold(el) {
        reset(el);
        el.querySelector('.mp-ca-bar').style.width = '100%';
    }

    function wire(el) {
        if (el._mpCa) { return; }
        el._mpCa = true;
        all.push(el);
        size(el);
        el.addEventListener('click', function () {
            if (el.classList.contains('mp-ca-open')) { close(el); return; }
            size(el);
            el.offsetHeight; // layout the closed state so opening animates
            el.classList.add('mp-ca-open');
            if (el._hover) { hold(el); } else { run(el); }
        });
        el.addEventListener('mouseenter', function () { el._hover = true; if (el.classList.contains('mp-ca-open')) { hold(el); } });
        el.addEventListener('mouseleave', function () { el._hover = false; if (el.classList.contains('mp-ca-open')) { run(el); } });
        if (root.ResizeObserver && el.parentNode) {
            var lastW = null;
            new root.ResizeObserver(function (entries) {
                var w = entries && entries[0] ? entries[0].contentRect.width : null;
                if (w === lastW) { return; }
                lastW = w;
                size(el);
            }).observe(el.parentNode);
        }
    }

    root.mpCollapseAlert = {
        init: function (scope) {
            var s = scope || document;
            if (!s.querySelectorAll) { return; }
            Array.prototype.forEach.call(s.querySelectorAll('.mp-collapse-alert'), wire);
        },
        remeasure: function () {
            all = all.filter(function (el) { return document.documentElement.contains(el); });
            all.forEach(size);
        }
    };
    // alerts that arrive later (ajax tabs, modal bodies set with innerHTML, where inline scripts do not run) are wired as they appear
    if (root.MutationObserver) {
        new root.MutationObserver(function (mutations) {
            mutations.forEach(function (m) {
                Array.prototype.forEach.call(m.addedNodes, function (n) {
                    if (n.nodeType !== 1) { return; }
                    if (n.matches && n.matches('.mp-collapse-alert')) { wire(n); }
                    root.mpCollapseAlert.init(n);
                });
            });
        }).observe(document.documentElement, { childList: true, subtree: true });
    }
    root.mpCollapseAlert.init(document);
    root.addEventListener('resize', root.mpCollapseAlert.remeasure);
    if (root.mQuery) { root.mQuery(document).on('shown.bs.tab shown.bs.modal', root.mpCollapseAlert.remeasure); }
}(window));
