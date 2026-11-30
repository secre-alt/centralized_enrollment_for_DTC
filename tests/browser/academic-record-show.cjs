// Real Blade fixtures rendered by AcademicRecordManagementTest; no server mutations.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const role of ['registrar', 'admin']) for (const state of ['empty', 'populated']) {
            const source = fs.readFileSync(path.join(testing, `academic-record-${role}-${state}.html`), 'utf8');
            for (const width of [320, 768, 1280]) for (const dark of [false, true]) {
                const page = await browser.newPage({ viewport: { width, height: 1000 } });
                await page.route('**/*', route => route.abort());
                const markup = await page.evaluate(source => {
                    const doc = new DOMParser().parseFromString(source, 'text/html');
                    return doc.querySelector('.academic-record-heading').outerHTML + doc.querySelector('.academic-record-page').outerHTML;
                }, source);
                await page.setContent(`<!doctype html><meta charset="utf-8"><body class="${dark ? 'dtc-dark' : ''}"><div class="content-wrapper"><header class="content-header">${markup.slice(0, markup.indexOf('<div class="registrar-workspace'))}</header><main class="content">${markup.slice(markup.indexOf('<div class="registrar-workspace'))}</main></div></body>`);
                for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/registrar-workspace.css', 'public/css/academic-record-show.css']) {
                    await page.addStyleTag({ content: fs.readFileSync(path.join(root, file), 'utf8').replace(/^@import.*$/gm, '') });
                }
                await page.addStyleTag({ content: 'body{margin:0}.content-wrapper{margin:0!important;padding:16px}.content{padding:0!important}.content-header{padding:0 0 20px!important}' });
                assert.equal(await page.locator('.ar-history-section').count(), 2);
                assert.equal(await page.locator('.record-history-empty').count(), state === 'empty' ? 2 : 0);
                for (const cell of await page.locator('.record-history-empty').all()) assert.ok(await cell.isVisible());
                assert.equal(await page.locator('.record-overview > section').first().getAttribute('class'), 'record-information');
                assert.equal(await page.locator('.record-overview').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length), width < 768 ? 1 : 2);
                for (const button of await page.locator('.record-heading-actions .btn, .record-account-actions .btn').all()) {
                    assert.ok((await button.boundingBox()).height >= 44, 'Actions retain accessible heights');
                }
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${role}/${state}/${width}: no page overflow`);
                await page.screenshot({ path: path.join(testing, `academic-record-${role}-${state}-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
                await page.close();
            }
        }
        console.log('PASS: record overview, empty/populated histories and actions across 24 role/viewport/theme cases.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
