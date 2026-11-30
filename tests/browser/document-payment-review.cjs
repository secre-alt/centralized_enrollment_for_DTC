// Full Blade fixtures from DocumentPaymentReceiptTest; no real payment submissions.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing/document-payment-review');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const state of ['list', 'cash', 'gcash', 'verified']) for (const width of [320, 768, 1280]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 836 } });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet'
                    && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) return route.fulfill({ path: asset, contentType: 'text/css' });
                return route.abort();
            });
            const markup = await page.evaluate(source => {
                const doc = new DOMParser().parseFromString(source, 'text/html');
                doc.querySelectorAll('script').forEach(el => el.remove());
                doc.querySelector('.preloader')?.remove();
                doc.body.classList.remove('sidebar-open');
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, fs.readFileSync(path.join(directory, state + '.html'), 'utf8'));
            await page.setContent(markup);
            await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important}' });
            await page.evaluate(dark => {
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.toggle('sidebar-collapse', innerWidth < 992);
            }, dark);
            await page.addScriptTag({ content: fs.readFileSync(path.join(root, 'public/js/dtc-feedback.js'), 'utf8') });
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${state}/${width}: no overflow`);
            const header = await page.locator('.content-header > .container-fluid').boundingBox();
            const content = await page.locator('.cashier-payment-page').boundingBox();
            assert.ok(Math.abs(header.x - content.x) < 1 && Math.abs(header.width - content.width) < 1, `${state}/${width}: page edges align`);
            if (state === 'list') {
                assert.ok(await page.locator('.dtc-pay-fee').first().evaluate(el => getComputedStyle(el).color === getComputedStyle(el.closest('.cashier-payment-page')).color));
                assert.ok((await page.locator('th .sr-only').allTextContents()).every(text => text === 'Actions'));
            }
            if (state === 'cash' || state === 'gcash') {
                const trigger = page.locator('.cashier-payment-review [data-dtc-confirm]').first();
                if (state === 'cash') {
                    await trigger.click();
                    assert.equal(await page.locator('.dtc-confirm-modal').isVisible(), false, 'required receipt validated before dialog');
                    await page.locator('#walkin-receipt').fill('UI-TEST-ONLY');
                }
                await trigger.click();
                await page.locator('.dtc-confirm-modal').waitFor({ state: 'visible' });
                await page.screenshot({ path: path.join(directory, `${state}-${width}-${dark ? 'dark' : 'light'}-confirm.png`) });
                await page.locator('#dtcConfirmCancel').click();
                await page.waitForFunction(() => document.activeElement?.matches('[data-dtc-confirm]'));
                await page.evaluate(() => {
                    window.fixtureSubmits = 0;
                    document.addEventListener('submit', event => { event.preventDefault(); window.fixtureSubmits++; });
                });
                await trigger.click();
                await page.locator('#dtcConfirmOk').click();
                assert.equal(await page.evaluate(() => window.fixtureSubmits), 1, 'one confirmed submission');
            }
            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            const control = page.locator('.cashier-payment-page a.btn:visible, .cashier-payment-page button.btn:visible').last();
            const box = await control.boundingBox();
            const footer = await page.locator('.main-footer').boundingBox();
            assert.ok(box.y + box.height <= footer.y + 1, `${state}/${width}: final control clears footer`);
            await control.click({ trial: true });
            await page.screenshot({ path: path.join(directory, `${state}-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.close();
        }
        console.log('PASS: 24 full-shell payment fixtures; alignment, overflow, confirmation validation/cancel/submit and footer clearance.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
