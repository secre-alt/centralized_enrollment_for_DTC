// Uses the real Blade fixture rendered by AcademicRecordManagementTest.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const source = fs.readFileSync(path.join(testing, 'academic-record-edit.html'), 'utf8');
        for (const width of [320, 768, 1280, 1600]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 836 } });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet'
                    && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) {
                    return route.fulfill({ path: asset, contentType: 'text/css' });
                }
                return route.abort();
            });
            const markup = await page.evaluate(source => {
                const doc = new DOMParser().parseFromString(source, 'text/html');
                doc.querySelectorAll('script').forEach(script => script.remove());
                // Fixture omits startup scripts; inspect the settled page after its loading screen closes.
                doc.querySelector('.preloader')?.remove();
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, source);
            await page.setContent(markup);
            await page.evaluate(dark => document.body.classList.toggle('dtc-dark', dark), dark);
            await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important}' });
            await page.addScriptTag({ content: fs.readFileSync(path.join(root, 'public/js/academic-record-form.js'), 'utf8') });
            const heading = await page.locator('.academic-record-form-heading').boundingBox();
            const form = await page.locator('.academic-record-form-page').boundingBox();
            const container = await page.locator('.content > .container-fluid').boundingBox();
            for (const box of [heading, form]) {
                assert.ok(Math.abs(box.x - container.x) < 1 && Math.abs(box.width - container.width) < 1, `${width}: heading/form align to shared page container`);
            }
            if (width >= 576) {
                for (const [option, field] of [[0, '#student_number'], [1, '#first_name']]) {
                    const choice = await page.locator('.record-type-options > label').nth(option).boundingBox();
                    const input = await page.locator(field).boundingBox();
                    assert.ok(Math.abs(choice.x - input.x) < 1 && Math.abs(choice.width - input.width) < 1, `${width}: corresponding section columns align`);
                }
            }
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${width}: no horizontal overflow`);
            assert.equal(await page.locator('#academic_status').isDisabled(), true);
            assert.equal(await page.locator('#email').getAttribute('readonly'), '');
            assert.equal(await page.locator('#enrolled_ay').getAttribute('readonly'), '');
            assert.equal(await page.locator('#first_name').getAttribute('required'), null);
            const back = page.getByRole('link', { name: 'Back to record', exact: true });
            assert.equal(await back.getAttribute('href'), await page.getByRole('link', { name: 'Cancel', exact: true }).getAttribute('href'));
            assert.ok((await back.boundingBox()).height >= 44);
            const save = page.getByRole('button', { name: 'Save changes', exact: true });
            await save.scrollIntoViewIfNeeded();
            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            const footer = await page.locator('.main-footer').boundingBox();
            const saveBox = await save.boundingBox();
            assert.ok(saveBox.y >= 0 && saveBox.y + saveBox.height <= footer.y, `${width}: final action clears fixed footer at bottom of page`);
            const coveringElement = await save.evaluate(el => {
                const box = el.getBoundingClientRect();
                const hit = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
                return el.contains(hit) ? null : hit?.outerHTML.slice(0, 400);
            });
            assert.equal(coveringElement, null, `${width}: Save covered by ${coveringElement}`);
            await page.screenshot({ path: path.join(testing, `academic-record-edit-${width}-${dark ? 'dark' : 'light'}-bottom.png`) });
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.screenshot({ path: path.join(testing, `academic-record-edit-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
            await page.close();
        }
        console.log('PASS: full-shell page/column alignment, protected fields, return links and footer clearance at four widths in light/dark mode.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
