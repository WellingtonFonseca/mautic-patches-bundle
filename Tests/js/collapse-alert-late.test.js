// Test-tags: areas=segment risks=UI
// collapse-alert.js wires alerts that arrive after load (ajax tabs, modal bodies set with innerHTML): the segment details modal.
'use strict';

const test   = require('node:test');
const assert = require('node:assert');

function makeEl(matchesAlert) {
    const classes = new Set(), listeners = {};
    const bar  = { style: { width: '0', transition: '' }, offsetWidth: 1 };
    const text = { style: { width: '', flex: '' }, offsetWidth: 200 };
    return {
        nodeType: 1, offsetParent: {}, parentNode: null, offsetHeight: 60,
        style: { transition: '', height: '', setProperty() {} },
        classList: { add: (c) => classes.add(c), remove: (c) => classes.delete(c), contains: (c) => classes.has(c), toggle: (c, on) => { on ? classes.add(c) : classes.delete(c); } },
        matches: (s) => matchesAlert && s === '.mp-collapse-alert',
        querySelectorAll: () => [],
        querySelector: (s) => (s === '.mp-ca-bar' ? bar : text),
        addEventListener: (n, f) => { (listeners[n] = listeners[n] || []).push(f); },
        fire: (n) => (listeners[n] || []).forEach((f) => f()),
        isOpen: () => classes.has('mp-ca-open'),
    };
}

let observerCb = null;
global.window = {
    addEventListener() {},
    MutationObserver: function (cb) { observerCb = cb; this.observe = () => {}; },
};
global.document = { documentElement: { contains: () => true } }; // no querySelectorAll: init(document) must not throw
require('../../Assets/js/collapse-alert.js');

test('loading the script on a document without querySelectorAll does not throw and registers an observer', () => {
    assert.strictEqual(typeof observerCb, 'function');
});

test('an alert added later (modal body) is wired: click opens it', () => {
    const alertEl = makeEl(true);
    observerCb([{ addedNodes: [alertEl] }]);
    alertEl.fire('click');
    assert.strictEqual(alertEl.isOpen(), true);
});

test('an alert nested inside an added container is wired', () => {
    const alertEl = makeEl(false);
    const wrapper = makeEl(false);
    wrapper.querySelectorAll = () => [alertEl];
    observerCb([{ addedNodes: [wrapper] }]);
    alertEl.fire('click');
    assert.strictEqual(alertEl.isOpen(), true);
});

test('text nodes and non-alert elements are ignored without error', () => {
    const plain = makeEl(false);
    observerCb([{ addedNodes: [{ nodeType: 3 }, plain] }]);
    plain.fire('click');
    assert.strictEqual(plain.isOpen(), false);
});
