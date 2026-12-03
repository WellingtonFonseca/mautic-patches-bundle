// Test-tags: areas=campaign,contacts,segment risks=FLUXO
// The date value builder shared by the segment filters and the campaign condition "Contact fields" (Resources/js/date-value-builder.js).
'use strict';

const test   = require('node:test');
const assert = require('node:assert');
const dv     = require('../../Resources/js/date-value-builder.js');

const PT = {today: 'hoje', week_this: 'esta semana', month_last: 'mês anterior', anniversary: 'aniversário'};

test.beforeEach(() => dv.setRelative(PT));

test('valueOf relative: direction, number and unit become the text core understands', () => {
    assert.deepStrictEqual(dv.valueOf({mode: 'relative', dir: '-', num: '20', unit: 'week'}), {value: '-20 weeks'});
    assert.deepStrictEqual(dv.valueOf({mode: 'relative', dir: '+', num: '1', unit: 'day'}), {value: '+1 day'});
});

test('valueOf relative: zero, negative, decimal and empty numbers are rejected', () => {
    ['0', '-3', '1.5', '', 'abc'].forEach((n) => {
        const out = dv.valueOf({mode: 'relative', dir: '-', num: n, unit: 'day'});
        assert.strictEqual(out.field, 'num', 'num ' + n);
        assert.strictEqual(out.value, undefined);
    });
});

test('valueOf period: the keyword is the one of the server language', () => {
    assert.deepStrictEqual(dv.valueOf({mode: 'period', period: 'week_this'}), {value: 'esta semana'});
    assert.deepStrictEqual(dv.valueOf({mode: 'period', period: 'today'}), {value: 'hoje'});
});

test('valueOf period: english fallback when the server sent no keywords', () => {
    dv.setRelative(null);
    assert.deepStrictEqual(dv.valueOf({mode: 'period', period: 'week_this'}), {value: 'this week'});
    assert.deepStrictEqual(dv.valueOf({mode: 'period', period: 'month_last'}), {value: 'last month'});
});

test('valueOf birthday: plain anniversary, with slack, and invalid slack', () => {
    assert.deepStrictEqual(dv.valueOf({mode: 'birthday', slack: false}), {value: 'aniversário'});
    assert.deepStrictEqual(dv.valueOf({mode: 'birthday', slack: true, slackNum: '7'}), {value: '+7 days anniversary'});
    assert.deepStrictEqual(dv.valueOf({mode: 'birthday', slack: true, slackNum: '1'}), {value: '+1 day anniversary'});
    assert.strictEqual(dv.valueOf({mode: 'birthday', slack: true, slackNum: '0'}).field, 'slack');
});

test('valueOf fixed: no value of its own', () => {
    assert.deepStrictEqual(dv.valueOf({mode: 'fixed'}), {});
});

test('parseDate: each stored text goes back to its builder state', () => {
    assert.deepStrictEqual(dv.parseDate(''), {mode: 'fixed'});
    assert.deepStrictEqual(dv.parseDate('2026-12-03'), {mode: 'fixed'});
    assert.deepStrictEqual(dv.parseDate('2026-12-03 10:30:00'), {mode: 'fixed'});
    assert.deepStrictEqual(dv.parseDate('-20 weeks'), {mode: 'relative', dir: '-', num: '20', unit: 'week'});
    assert.deepStrictEqual(dv.parseDate('+1 day'), {mode: 'relative', dir: '+', num: '1', unit: 'day'});
    assert.deepStrictEqual(dv.parseDate('esta semana'), {mode: 'period', key: 'week_this'});
    assert.deepStrictEqual(dv.parseDate('HOJE'), {mode: 'period', key: 'today'});
    assert.deepStrictEqual(dv.parseDate('last month'), {mode: 'period', key: 'month_last'});
    assert.deepStrictEqual(dv.parseDate('aniversário'), {mode: 'birthday', slack: false, num: ''});
    assert.deepStrictEqual(dv.parseDate('+7 days anniversary'), {mode: 'birthday', slack: true, num: '7'});
});

test('parseDate: an unknown text is null (left untouched)', () => {
    assert.strictEqual(dv.parseDate('next tuesday maybe'), null);
});

test('parseDate and valueOf round trip for every period and relative text', () => {
    dv.PERIODS.forEach((p) => {
        const text = dv.periodText(p[0]);
        const st = dv.parseDate(text);
        assert.deepStrictEqual(st, {mode: 'period', key: p[0]}, text);
        assert.strictEqual(dv.valueOf({mode: 'period', period: st.key}).value, text);
    });
    ['-3 months', '+10 years', '-1 day'].forEach((t) => {
        const st = dv.parseDate(t);
        assert.strictEqual(dv.valueOf({mode: 'relative', dir: st.dir, num: st.num, unit: st.unit}).value, t);
    });
});
