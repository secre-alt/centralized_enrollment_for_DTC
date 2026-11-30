// Exercise the actual script with controlled network timing; no database writes.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const elements = new Map();
function element(name) {
    const listeners = {};
    const node = { name, value: '', checked: false, disabled: false, textContent: '',
        addEventListener: (event, callback) => { listeners[event] = callback; },
        fire: event => listeners[event]?.({ preventDefault() { node.prevented = true; } }) };
    elements.set(name, node);
    return node;
}
const names = ['start_date', 'end_date', 'start_time', 'end_time'];
names.forEach(element);
['closure-form', 'closure-impact-count', 'closure-impact', 'closure-confirm', 'closure-impact-token', 'closure-submit', 'closure-impact-refresh'].forEach(element);
const form = elements.get('closure-form');
form.elements = { namedItem: name => elements.get(name) };
form.dataset = { impactUrl: '/impact' };
let timer;
const requests = [];
vm.runInNewContext(fs.readFileSync('public/js/registrar-office-schedule.js', 'utf8'), {
    document: { getElementById: name => elements.get(name) }, URLSearchParams,
    setTimeout: callback => { timer = callback; }, clearTimeout: () => { timer = null; },
    window: { dtcFetch: () => new Promise(resolve => requests.push(resolve)) },
});
const get = name => elements.get(name);
const settle = () => new Promise(resolve => setImmediate(resolve));
async function run() {
    assert.equal(get('closure-submit').disabled, true);
    get('start_date').value = get('end_date').value = '2026-12-01';
    get('start_date').fire('input');
    timer();
    get('end_date').value = '2026-12-02';
    get('end_date').fire('input');
    timer();
    requests[1]({ ok: true, json: async () => ({ affected_appointments: 2, impact_token: 'new' }) });
    await settle();
    requests[0]({ ok: true, json: async () => ({ affected_appointments: 1, impact_token: 'old' }) });
    await settle();
    assert.equal(get('closure-impact-token').value, 'new');
    assert.match(get('closure-impact-count').textContent, /^2 /);
    get('closure-impact').checked = get('closure-confirm').checked = true;
    get('closure-impact').fire('change');
    assert.equal(get('closure-submit').disabled, false);
    get('end_date').fire('input');
    assert.equal(get('closure-impact').checked, false);
    assert.equal(get('closure-confirm').checked, false);
    assert.equal(get('closure-submit').disabled, true);
    assert.equal(get('closure-impact-token').value, '');
    timer();
    requests[2]({ ok: false });
    await settle();
    assert.equal(get('closure-impact').disabled, true);
    form.fire('submit');
    assert.equal(form.prevented, true);
    get('end_date').value = '';
    get('end_date').fire('input');
    assert.match(get('closure-impact-count').textContent, /Select dates/);
    get('end_date').value = '2026-12-02';
    get('start_time').value = '09:00';
    get('start_time').fire('input');
    assert.equal(timer, null);
    assert.equal(get('closure-submit').disabled, true);
    get('start_time').value = '';
    get('closure-impact-refresh').fire('click');
    timer();
    requests[3]({ ok: true, json: async () => ({ affected_appointments: 0, impact_token: 'retry' }) });
    await settle();
    assert.equal(get('closure-impact-token').value, 'retry');
    get('closure-impact').checked = get('closure-confirm').checked = true;
    get('closure-confirm').fire('change');
    assert.equal(get('closure-submit').disabled, false);
    form.prevented = false;
    form.fire('submit');
    assert.equal(form.prevented, false);
    assert.equal(get('closure-submit').disabled, true);
    console.log('Office closure script checks passed: stale responses, changed input, failure, missing dates, invalid partial closure, and submit guard.');
}
run().catch(error => { console.error(error); process.exitCode = 1; });
