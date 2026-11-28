// Test-tags: areas=appearance risks=UI
// The meaning -> color map of the badges (Assets/js/badge-color.js).
'use strict';

const test   = require('node:test');
const assert = require('node:assert');
const win    = require('./badge-setup.js');

test('mpBadgeColor: a meaning gives its color name', () => {
    assert.strictEqual(win.mpBadgeColor('production'), 'green');
    assert.strictEqual(win.mpBadgeColor('failed'), 'red');
    assert.strictEqual(win.mpBadgeColor('test'), 'purple');
    assert.strictEqual(win.mpBadgeColor('translation'), 'blue');
    assert.strictEqual(win.mpBadgeColor('draft'), 'cool-gray');
});

test('mpBadgeClass: badge- plus the color', () => {
    assert.strictEqual(win.mpBadgeClass('production'), 'badge-green');
    assert.strictEqual(win.mpBadgeClass('paused'), 'badge-orange');
});

test('an unknown or missing meaning is gray', () => {
    assert.strictEqual(win.mpBadgeClass('nope'), 'badge-gray');
    assert.strictEqual(win.mpBadgeClass(undefined), 'badge-gray');
    assert.strictEqual(win.mpBadgeClass(''), 'badge-gray');
});
