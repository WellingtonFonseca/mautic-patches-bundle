// Test-tags: areas=email risks=UI
// Runs the REAL script that EmailRightPanelSubscriber puts on the page (taken from the PHP class, not copied) on a fake
// email form: the right column shows only while the Advanced tab is active, and a save error inside it opens Advanced.
//
// Run inside the Mautic container, no extra dependencies (Node's built-in runner):
//   docker exec mautic-mautic_web-1 sh -c "cd /var/www/html/docroot/plugins/MauticPatchesBundle && node --test 'Tests/js/*.test.js'"
'use strict';

const test   = require('node:test');
const assert = require('node:assert');
const path   = require('node:path');
const vm     = require('node:vm');
const {execFileSync} = require('node:child_process');

const AUTOLOAD   = process.env.AUTOLOAD || '/var/www/html/vendor/autoload.php';
const CLASS_FILE = path.resolve(__dirname, '../../EventListener/EmailRightPanelSubscriber.php');

const SCRIPT = execFileSync('php', ['-r',
    `require ${JSON.stringify(AUTOLOAD)}; require ${JSON.stringify(CLASS_FILE)}; echo MauticPlugin\\MauticPatchesBundle\\EventListener\\EmailRightPanelSubscriber::script();`,
], {encoding: 'utf8'});

// opts: form (the page has the email form), advanced (the Advanced pane exists), advancedActive, error (right column has an error)
function load(opts) {
    const state = {rightVisible: null, leftWidth: null, tabShown: 0, resizes: 0, shownHandlers: [], ready: []};
    const none  = {length: 0};
    const adv   = {length: opts.advanced ? 1 : 0, hasClass: () => state.advActive};
    state.advActive = !!opts.advancedActive;
    const right = {
        length: 1,
        toggle: (on) => { state.rightVisible = on; return right; },
        find  : (s) => ({length: ('.has-error' === s && opts.error) ? 1 : 0}),
    };
    const left = {
        length  : 1,
        first   : () => left,
        css     : (k, v) => { state.leftWidth = v; return left; },
        on      : (ev, fn) => { if ('shown.bs.tab' === ev) { state.shownHandlers.push(fn); } return left; },
        siblings: () => ({first: () => right}),
    };
    const store = {};
    const form  = {
        length: 1,
        data  : (k, v) => { if (undefined === v) { return store[k]; } store[k] = v; return form; },
        find  : () => ({first: () => left}),
    };
    const tabLink = {first: () => ({tab: () => { state.tabShown++; state.advActive = true; }})};
    const mQuery  = (arg) => {
        if ('function' === typeof arg) { state.ready.push(arg); return; }
        if (arg.startsWith('form[')) { return opts.form ? form : none; }
        if ('#advanced-container' === arg) { return adv; }
        if (arg.startsWith('a[href')) { return tabLink; }
        return none;
    };
    const window = {dispatchEvent: () => { state.resizes++; }};
    const Mautic = {onPageLoad: () => 'loaded'};
    vm.runInNewContext(SCRIPT, {window, mQuery, Mautic, Event: function () {}});
    state.Mautic = Mautic;
    state.run    = () => state.ready.forEach((fn) => fn());

    return state;
}

test('on another tab the right column is hidden and the main column takes the whole width', () => {
    const s = load({form: true, advanced: true, advancedActive: false});
    s.run();
    assert.strictEqual(s.rightVisible, false);
    assert.strictEqual(s.leftWidth, '100%');
});

test('with Advanced active the right column is visible and the main column keeps its own width', () => {
    const s = load({form: true, advanced: true, advancedActive: true});
    s.run();
    assert.strictEqual(s.rightVisible, true);
    assert.strictEqual(s.leftWidth, '');
});

test('switching tabs re-syncs the column', () => {
    const s = load({form: true, advanced: true, advancedActive: false});
    s.run();
    assert.strictEqual(s.shownHandlers.length, 1);
    s.advActive = true;
    s.shownHandlers[0]();
    assert.strictEqual(s.rightVisible, true);
    s.advActive = false;
    s.shownHandlers[0]();
    assert.strictEqual(s.rightVisible, false);
    assert.ok(s.resizes >= 3, 'resize event so the editor relayouts');
});

test('a save error inside the right column opens the Advanced tab, so the error is seen', () => {
    const s = load({form: true, advanced: true, advancedActive: false, error: true});
    s.run();
    assert.strictEqual(s.tabShown, 1);
    assert.strictEqual(s.rightVisible, true);
});

test('no error: the tab is not forced open', () => {
    const s = load({form: true, advanced: true, advancedActive: false});
    s.run();
    assert.strictEqual(s.tabShown, 0);
});

test('a page without the email form or the Advanced pane is left alone', () => {
    for (const opts of [{form: false, advanced: true}, {form: true, advanced: false}]) {
        const s = load(opts);
        s.run();
        assert.strictEqual(s.rightVisible, null);
        assert.strictEqual(s.leftWidth, null);
    }
});

test('after a Mautic ajax page load the form is set up once, not twice', () => {
    const s = load({form: true, advanced: true, advancedActive: false});
    s.run();
    assert.strictEqual(s.Mautic.onPageLoad(), 'loaded');
    assert.strictEqual(s.shownHandlers.length, 1);
});
