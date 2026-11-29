// Test-tags: areas=plugin-settings risks=FLUXO
// What docs/_tools/build.py does: turns docs/*.md into one index.html with the sidebar, the plugin icon and the version read
// from Config/config.php, and fails loudly when a page is broken (no silent empty site on Pages).
//
//   docker exec mautic-mautic_web-1 sh -c "cd /var/www/html/docroot/plugins/MauticPatchesBundle && node --test 'Tests/js/*.test.js'"
'use strict';

const test   = require('node:test');
const assert = require('node:assert');
const fs     = require('node:fs');
const os     = require('node:os');
const path   = require('node:path');
const {spawnSync} = require('node:child_process');

const ROOT  = path.resolve(__dirname, '../..');
const BUILD = path.join(ROOT, 'docs/_tools/build.py');

function build(docs, out) {
    return spawnSync('python3', [BUILD, docs, out], {encoding: 'utf8'});
}

test('docs-site-build · real docs build into index.html with sidebar, version and icon', () => {
    const out = fs.mkdtempSync(path.join(os.tmpdir(), 'docs-site-build-'));
    const r = build(path.join(ROOT, 'docs'), out);
    assert.strictEqual(r.status, 0, r.stderr);
    const html = fs.readFileSync(path.join(out, 'index.html'), 'utf8');
    assert.ok(fs.existsSync(path.join(out, '.nojekyll')));
    const version = /'version'\s*=>\s*'([^']+)'/.exec(fs.readFileSync(path.join(ROOT, 'Config/config.php'), 'utf8'))[1];
    assert.ok(html.includes('Versão ' + version), 'version from config.php in header');
    assert.ok(html.includes('src="data:image/png;base64,'), 'plugin icon embedded');
    const pages = fs.readdirSync(path.join(ROOT, 'docs')).filter(f => /^\d.*\.md$/.test(f));
    assert.ok(pages.length >= 8);
    assert.ok((html.match(/<div class="prose">/g) || []).length === pages.length, 'one prose block per page');
    assert.ok(/<a href="#[^"]+">/.test(html), 'sidebar links');
    assert.ok(!/\{\{|:::/.test(html), 'no unconverted markup left');
});

test('docs-site-build · missing site.txt fails (no empty site)', () => {
    const docs = fs.mkdtempSync(path.join(os.tmpdir(), 'docs-site-build-in-'));
    fs.writeFileSync(path.join(docs, '01-x.md'), '---\nid: x\ntitulo: X\ngrupo: G\n---\n## A\ntexto\n');
    const r = build(docs, path.join(docs, 'out'));
    assert.notStrictEqual(r.status, 0);
});
