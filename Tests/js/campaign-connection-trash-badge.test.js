// Test-tags: areas=campaign risks=FLUXO,UI
// The unlink control of the campaign builder is the animated icon badge (Resources/js/campaign-connection-trash.js, makeButton + install):
// an icon, the label in the user's language (the title of the config) and an accessible name; the label opens on hover through the CSS.
// Runs the REAL script against a fake document; the look in the browser is checked in scripts/5/e2e/tests/campaign-connection-trash.spec.js.
//
//   docker exec mautic-mautic_web-1 sh -c "cd /var/www/html/docroot/plugins/MauticPatchesBundle && node --test 'Tests/js/*.test.js'"
'use strict';

const test   = require('node:test');
const assert = require('node:assert');
const path   = require('node:path');
const vm     = require('node:vm');
const fs     = require('node:fs');

const SOURCE = fs.readFileSync(path.resolve(__dirname, '../../Resources/js/campaign-connection-trash.js'), 'utf8');

function el() {
    const e = {style: {}, children: [], attrs: {}, listeners: {}, className: '', textContent: ''};
    e.setAttribute = (k, v) => { e.attrs[k] = v; };
    e.appendChild = (c) => { e.children.push(c); c.parentNode = e; };
    e.addEventListener = (n, fn) => { e.listeners[n] = fn; };
    return e;
}

function setup(title) {
    const styles = [];
    const document = {createElement: () => el(), head: {appendChild: (s) => styles.push(s.textContent)}, addEventListener() {}, getElementById: () => null, querySelectorAll: () => []};
    const root = {document};
    const circle = el();
    circle.parentNode = el();
    const line = {endpoints: [{}, {canvas: circle}]};
    const handlers = {};
    const inst = {
        getContainer: () => ({closest: () => null}),
        getAllConnections: () => [line],
        bind: (n, fn) => { (handlers[n] = handlers[n] || []).push(fn); },
        deleteConnection: (c) => { inst.deleted = c; },
    };
    const Mautic = {campaignBuilderInstance: inst, onPageLoad() {}, prepareCampaignCanvas() {}};
    vm.runInNewContext(SOURCE, root, {filename: 'campaign-connection-trash.js'});
    root.mauticPatchesConnectionTrashApi.install(Mautic, {title});
    const button = circle.parentNode.children[0];

    return {button, styles, inst, line};
}

test('clicking the badge unlinks that line', () => {
    const {button, inst, line} = setup('Desconectar');
    let prevented = false;
    button.listeners.click({preventDefault() { prevented = true; }, stopPropagation() {}});
    assert.strictEqual(inst.deleted, line);
    assert.ok(prevented);
});
