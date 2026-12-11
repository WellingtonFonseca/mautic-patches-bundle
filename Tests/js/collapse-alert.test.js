// Test-tags: areas=segment risks=UI
// The collapsible auto-close alert (Assets/js/collapse-alert.js): click opens, closes alone after 2s, hover holds it open, click closes at once.
'use strict';

const test   = require('node:test');
const assert = require('node:assert');

function makeEl() {
    const classes = new Set(), listeners = {}, styleProps = {};
    const bar  = { style: { width: '0', transition: '' }, offsetWidth: 1 };
    const text = { style: { width: '', flex: '' }, offsetWidth: 200 };
    const el = {
        offsetParent: {}, parentNode: null, offsetHeight: 60, _bar: bar, _props: styleProps,
        style: { transition: '', height: '', setProperty: (k, v) => { styleProps[k] = v; } },
        classList: {
            add: (c) => classes.add(c), remove: (c) => classes.delete(c), contains: (c) => classes.has(c),
            toggle: (c, on) => { on ? classes.add(c) : classes.delete(c); },
        },
        querySelector: (s) => (s === '.mp-ca-bar' ? bar : text),
        addEventListener: (n, f) => { (listeners[n] = listeners[n] || []).push(f); },
        fire: (n) => (listeners[n] || []).forEach((f) => f()),
        isOpen: () => classes.has('mp-ca-open'),
    };
    return el;
}

global.window = { addEventListener() {} };
global.document = { documentElement: { contains: () => true } };
require('../../Assets/js/collapse-alert.js');
const ca = global.window.mpCollapseAlert;

function wired(t) {
    t.mock.timers.enable({ apis: ['setTimeout'] });
    const el = makeEl();
    ca.init({ querySelectorAll: () => [el] });
    return el;
}

test('click opens the alert and it closes alone after 2s', (t) => {
    const el = wired(t);
    assert.strictEqual(el.isOpen(), false);
    el.fire('click');
    assert.strictEqual(el.isOpen(), true);
    t.mock.timers.tick(1999);
    assert.strictEqual(el.isOpen(), true);
    t.mock.timers.tick(1);
    assert.strictEqual(el.isOpen(), false);
});

test('mouse over keeps it open past 2s with the bar full', (t) => {
    const el = wired(t);
    el.fire('click');
    t.mock.timers.tick(1000);
    el.fire('mouseenter');
    t.mock.timers.tick(10000);
    assert.strictEqual(el.isOpen(), true);
    assert.strictEqual(el._bar.style.width, '100%');
});

test('mouse out restarts the 2s countdown from zero', (t) => {
    const el = wired(t);
    el.fire('click');
    el.fire('mouseenter');
    t.mock.timers.tick(5000);
    el.fire('mouseleave');
    t.mock.timers.tick(1999);
    assert.strictEqual(el.isOpen(), true);
    t.mock.timers.tick(1);
    assert.strictEqual(el.isOpen(), false);
});

test('a click while open closes it at once and the old countdown does not reopen or break it', (t) => {
    const el = wired(t);
    el.fire('click');
    t.mock.timers.tick(500);
    el.fire('click');
    assert.strictEqual(el.isOpen(), false);
    el.fire('click');
    t.mock.timers.tick(1600); // 2100 after the first click: the first timer must be gone
    assert.strictEqual(el.isOpen(), true);
    t.mock.timers.tick(400);
    assert.strictEqual(el.isOpen(), false);
});

test('opening with the mouse already over it holds it open', (t) => {
    const el = wired(t);
    el.fire('mouseenter');
    el.fire('click');
    t.mock.timers.tick(5000);
    assert.strictEqual(el.isOpen(), true);
});

test('mouse out on a closed alert does not open it', (t) => {
    const el = wired(t);
    el.fire('mouseenter');
    el.fire('mouseleave');
    assert.strictEqual(el.isOpen(), false);
});

test('init twice wires an alert once (one click opens, not open+close)', (t) => {
    const el = wired(t);
    ca.init({ querySelectorAll: () => [el] });
    el.fire('click');
    assert.strictEqual(el.isOpen(), true);
});

test('the open height and text width are measured from the text and kept closed-state', (t) => {
    const el = wired(t);
    assert.strictEqual(el._props['--mp-ca-open'], '60px');
    assert.strictEqual(el._props['--mp-ca-tw'], '200px');
    assert.strictEqual(el.isOpen(), false);
});
