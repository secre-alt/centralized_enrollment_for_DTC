// Native form checks against rendered testing-only Blade HTML; no network or database access.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');
const source = path.join(testing, 'walk-in-release-form.html');
assert.ok(fs.existsSync(source), 'Run WalkInDocumentReleaseTest first to render the testing fixture.');
const directory = fs.mkdtempSync(path.join(testing, 'walk-in-browser-'));
assert.equal(path.dirname(path.resolve(directory)), testing);
const html = fs.readFileSync(source, 'utf8').match(/<form\b[^>]*action="[^"]*\/documents\/walk-in-release"[\s\S]*?<\/form>/i)?.[0];
assert.ok(html, 'Rendered collection form missing.');
const fixture = path.join(directory, 'fixture.html');
fs.writeFileSync(fixture, '<!doctype html><meta charset="utf-8"><body>' + html + `<script>
try {
    function check(value, message) { if (!value) throw Error(message); }
    const form = document.querySelector('form[action$="/documents/walk-in-release"]');
    check(form, 'Collection form missing');
    const eligible = form.querySelectorAll('input[name="document_ids[]"]:enabled');
    const unpaid = form.querySelectorAll('input[name="document_ids[]"]:disabled');
    check(eligible.length === 2 && unpaid.length === 1, 'Payment eligibility controls missing');
    check(!form.checkValidity(), 'Physical handover confirmation must be required');
    eligible[0].checked = true;
    check(!form.checkValidity(), 'Selection alone must not confirm physical handover');
    form.querySelector('[name="handover_confirmed"]').checked = true;
    check(form.checkValidity(), 'Confirmed selection should be valid');
    const data = new FormData(form);
    check(data.getAll('document_ids[]').length === 1 && data.getAll('document_ids[]')[0] === eligible[0].value, 'Unpaid or unselected document entered the command');
    check(data.get('operation_key') && data.get('claimant_id'), 'Command identity missing');
    document.body.dataset.testResult = 'passed';
} catch (error) { document.body.dataset.testResult = error.message; }
</script>`);
(async () => {
    let browser;
    try {
        const edge = process.env.EDGE_BINARY || 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe';
        browser = await chromium.launch({ executablePath: edge, headless: true });
        const page = await browser.newPage();
        await page.goto(pathToFileURL(fixture).href);
        assert.equal(await page.locator('body').getAttribute('data-test-result'), 'passed');
        console.log('Edge rendered walk-in form: payment controls, exact selection, command identity and required physical confirmation passed.');
    } finally {
        await browser?.close();
        assert.equal(path.dirname(path.resolve(directory)), testing);
        fs.rmSync(directory, { recursive: true, force: true });
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
