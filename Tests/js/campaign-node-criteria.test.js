// Test-tags: areas=campaign risks=UI,DADOS
// The criteria of the campaign condition "Contact fields" / Custom Objects field value under the name of its node
// (Resources/js/campaign-node-criteria.js): the lines in the labels of the form (not aliases) and the block of the node.
//
//   docker exec mautic-mautic_web-1 sh -c "cd /var/www/html/docroot/plugins/MauticPatchesBundle && node --test 'Tests/js/*.test.js'"
'use strict';

const test   = require('node:test');
const assert = require('node:assert');
const fs     = require('node:fs');
const path   = require('node:path');
const vm     = require('node:vm');

// the script reads its labels from window.mauticPatchesCriteria: run it with a window of its own
const SOURCE = fs.readFileSync(path.join(__dirname, '../../Resources/js/campaign-node-criteria.js'), 'utf8');
function load(data) {
    const win = {mauticPatchesCriteria: data};
    vm.runInNewContext(SOURCE, {window: win, module: undefined});

    return win.mauticPatchesCriteriaApi;
}

const CATALOG = {
    city:  {group: 'Contato', label: 'Cidade', operators: {eq: 'igual a', like: 'contém', empty: 'está vazio'}, options: {}},
    state: {group: 'Contato', label: 'Estado', operators: {in: 'está em'}, options: {SP: 'São Paulo', RJ: 'Rio de Janeiro'}},
    industry: {group: 'Empresa', label: 'Setor', operators: {eq: 'igual a'}, options: {}},
};
const OBJECTS = {7: {name: 'Pedido', fields: {name: {label: 'Nome', options: {}}, 12: {label: 'Status', options: {paid: 'Pago', open: 'Aberto'}}}}};

const texts = (api, type, properties) => Array.from(api.lines(type, properties)).map((l) => (l.group ? l.group + ' ' : '') + l.text);

test('no properties or no field: no line', () => {
    const api = load({catalog: CATALOG});
    assert.deepStrictEqual(Array.from(api.lines(api.TYPE, null)), []);
    assert.deepStrictEqual(Array.from(api.lines(api.TYPE, {field: '', operator: 'eq', value: 'x'})), []);
});

test('a contact field shows group, label, operator label and value, not the aliases', () => {
    const api = load({catalog: CATALOG});
    assert.deepStrictEqual(texts(api, api.TYPE, {field: 'city', operator: 'like', value: 'Rec'}), ['Contato Cidade contém Rec']);
});

test('a select value A|B is shown with the labels of its options', () => {
    const api = load({catalog: CATALOG});
    assert.deepStrictEqual(texts(api, api.TYPE, {field: 'state', operator: 'in', value: 'SP|RJ'}), ['Contato Estado está em São Paulo, Rio de Janeiro']);
});

test('empty / !empty show no value', () => {
    const api = load({catalog: CATALOG});
    assert.deepStrictEqual(texts(api, api.TYPE, {field: 'city', operator: 'empty', value: 'ignored'}), ['Contato Cidade está vazio']);
});

test('the additional criteria come after the first, a company field has its own group', () => {
    const api = load({catalog: CATALOG});
    const out = texts(api, api.TYPE, {field: 'city', operator: 'eq', value: 'Recife', additionalCriteria: {1: {field: 'industry', operator: 'eq', value: 'TI'}, 2: {field: '', operator: 'eq'}}});
    assert.deepStrictEqual(out, ['Contato Cidade igual a Recife', 'Empresa Setor igual a TI']);
});

test('an unknown field or operator falls back to the stored text, the node still tells what is applied', () => {
    const api = load({catalog: CATALOG});
    assert.deepStrictEqual(texts(api, api.TYPE, {field: 'gone', operator: 'eq', value: 'x'}), ['gone eq x']);
});

test('a Custom Object condition uses the name of the object, the label of its field and of the option', () => {
    const api = load({catalog: CATALOG, objects: OBJECTS});
    assert.deepStrictEqual(texts(api, 'custom_item.7.fieldvalue', {field: '12', operator: 'eq', value: 'paid'}), ['Pedido Status igual a Pago']);
    assert.deepStrictEqual(texts(api, 'custom_item.7.fieldvalue', {field: 'name', operator: 'like', value: 'abc'}), ['Pedido Nome contém abc']);
});

test('type patterns: only the field-value condition of a Custom Object matches CO_TYPE', () => {
    const api = load({});
    assert.ok(api.CO_TYPE.test('custom_item.7.fieldvalue'));
    assert.ok(!api.CO_TYPE.test('custom_item.7.other'));
    assert.ok(!api.CO_TYPE.test('lead.field_values'));
    assert.strictEqual(api.TYPE, 'lead.field_values');
});

// --- the block of a node, with a minimal DOM ---

function el(cls) {
    return {
        className: cls || '', children: [], attrs: {}, title: '', textContent: '', parent: null,
        setAttribute(k, v) { this.attrs[k] = v; }, getAttribute(k) { return this.attrs[k] === undefined ? null : this.attrs[k]; },
        appendChild(c) { c.parent = this; this.children.push(c); return c; },
        remove() { this.parent.children = this.parent.children.filter((c) => c !== this); },
        querySelector(sel) { return this.find(sel); },
        find(sel) { const cls = sel.replace(':scope > ', '').replace(/^\./, ''); return this.children.find((c) => c.className === cls) || null; },
        ownerDocument: null,
    };
}
function makeNode() {
    const doc = {createElement: () => el(''), createTextNode: (t) => ({text: t})};
    const type = el('campaign-event-type');
    type.ownerDocument = doc;
    const node = {ownerDocument: doc, querySelector: (sel) => (sel === '.campaign-event-type' ? type : null)};
    doc.createElement = () => { const e = el(''); e.ownerDocument = doc; return e; };
    return {node, type};
}

const setup = () => load({});

test('setCriteria puts one line per criterion under the node, grouped', () => {
    const api = setup();
    const {node, type} = makeNode();
    assert.strictEqual(api.setCriteria(node, [{group: 'Contato', text: 'Cidade igual a Recife'}, {group: 'Empresa', text: 'Setor igual a TI'}]), true);
    const block = type.children[0];
    assert.strictEqual(block.className, 'campaign-event-criteria');
    assert.strictEqual(block.children.length, 2);
    assert.strictEqual(block.title, 'Contato Cidade igual a Recife\nEmpresa Setor igual a TI');
});

test('the same criteria again change nothing (no redraw, no revalidate)', () => {
    const api = setup();
    const {node} = makeNode();
    const t = [{group: '', text: 'Cidade igual a Recife'}];
    assert.strictEqual(api.setCriteria(node, t), true);
    assert.strictEqual(api.setCriteria(node, t), false);
});

test('edited criteria replace the block; removing every criterion removes it', () => {
    const api = setup();
    const {node, type} = makeNode();
    api.setCriteria(node, [{group: '', text: 'A'}]);
    assert.strictEqual(api.setCriteria(node, [{group: '', text: 'B'}]), true);
    assert.strictEqual(type.children.length, 1);
    assert.strictEqual(type.children[0].title, 'B');
    assert.strictEqual(api.setCriteria(node, []), true);
    assert.strictEqual(type.children.length, 0);
    assert.strictEqual(api.setCriteria(node, []), false);
});

test('a node without the type area is left alone', () => {
    const api = setup();
    assert.strictEqual(api.setCriteria({querySelector: () => null}, [{group: '', text: 'A'}]), false);
});
