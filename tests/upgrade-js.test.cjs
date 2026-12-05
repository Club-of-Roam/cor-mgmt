const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../js/cor-mgmt-upgrade.js'), 'utf8');

function harness(responses, options = {}) {
    let submit;
    const calls = [];
    const element = () => ({children: [], append(item) { this.children.push(item); }});
    const status = {...element(), textContent: '', hidden: true, className: ''};
    const activation = {hidden: options.stage !== 'activation'};
    const consent = {required: false};
    const run = {hidden: false};
    const button = {disabled: false, value: 'start', textContent: 'Prepare'};
    const selectors = {'[data-upgrade-activation]': activation, '[name="upgrade_activate"]': consent, '[data-upgrade-status]': status, '[data-upgrade-run]': run};
    const form = {
        dataset: {url: options.foreign ? 'https://other.invalid/ajax' : '/ajax'},
        reportValidity: () => options.valid !== false,
        querySelector: key => selectors[key], querySelectorAll: () => [button],
        elements: {upgrade_fingerprint: {value: ''}},
        addEventListener: (_, fn) => { submit = fn; },
        setAttribute: () => {}, removeAttribute: () => {},
    };
    class Fields extends FormData { constructor() { super(); this.set('cor_mgmt_nonce', 'synthetic'); } }
    vm.runInNewContext(source, {
        document: {querySelectorAll: () => [form], createElement: element},
        window: {fetch: true, location: {href: 'https://example.invalid/admin', origin: 'https://example.invalid'}},
        URL, FormData: Fields,
        fetch: async (url, settings) => {
            calls.push({url: String(url), operation: settings.body.get('upgrade_operation'), ...settings});
            const data = responses.shift();
            if (data instanceof Error) throw data;
            return {ok: data.success, json: async () => data};
        },
    });
    return {calls, status, activation, consent, run, button, form,
        submit: value => submit({submitter: {...button, value}, preventDefault: () => {}})};
}
const result = (stage, extra = {}) => ({success: true, data: {stage, done: ['review', 'activation', 'complete'].includes(stage), message: `Stage ${stage}`, ...extra}});

test('upgrade requires confirmations and a same-origin endpoint; never starts on load', async () => {
    for (const options of [{valid: false}, {foreign: true}]) {
        const h = harness([], options); assert.equal(h.calls.length, 0); await h.submit('start'); assert.equal(h.calls.length, 0);
    }
});
test('read-only preflight bypasses maintenance confirmations and displays findings as a warning', async () => {
    const h = harness([result('review', {issues: ['missing source'], fingerprint: 'abc'})], {valid: false});
    await h.submit('review'); assert.equal(h.calls.length, 1); assert.equal(h.calls[0].operation, 'review');
    assert.match(h.status.className, /notice-warning/); assert.equal(h.form.elements.upgrade_fingerprint.value, 'abc');
    assert.equal(h.status.children[0].children[0].textContent, 'missing source');
});
test('preparation stops at activation, shows the report and requires separate consent', async () => {
    const h = harness([result('core'), result('archives'), result('activation', {details: ['Copied images: 4. Unavailable: 1.']})]);
    await h.submit('start'); assert.deepEqual(h.calls.map(c => c.operation), ['start', 'advance', 'advance']);
    assert.equal(h.activation.hidden, false); assert.equal(h.consent.required, true); assert.equal(h.run.hidden, true);
    assert.match(h.status.children[0].children[0].textContent, /Unavailable: 1/);
    assert.equal(h.button.disabled, false);
});
test('a resumed activation also requires consent, then finishes with a success notice', async () => {
    const h = harness([result('complete')], {stage: 'activation'}); assert.equal(h.consent.required, true);
    await h.submit('activate'); assert.equal(h.calls.length, 1); assert.equal(h.calls[0].operation, 'activate');
    assert.equal(h.activation.hidden, true); assert.equal(h.consent.required, false); assert.match(h.status.className, /notice-success/);
    assert.equal(h.calls[0].credentials, 'same-origin'); assert.equal(h.calls[0].redirect, 'error');
});
test('errors and inconsistent responses stop without retry or automatic activation', async () => {
    for (const response of [new Error('Network failed'), {success: false, data: {message: 'Permission denied'}}, result('core', {done: true}), result('activation', {done: false}), result('review', {issues: 'bad'}), result('activation', {details: [42]})]) {
        const h = harness([response]); await h.submit('start'); assert.equal(h.calls.length, 1); assert.match(h.status.className, /notice-error/);
        assert.equal(h.button.disabled, false);
    }
});
