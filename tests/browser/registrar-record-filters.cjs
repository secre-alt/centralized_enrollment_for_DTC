// Full Blade shell from RegistrarWorkspaceLayoutTest; no live data mutations.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const type of ['students', 'alumni']) for (const width of [320, 768, 1280, 1600]) for (const dark of [false, true]) {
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
                doc.querySelector('#recordsFilterPanel').classList.add('show');
                doc.body.classList.remove('sidebar-open');
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, fs.readFileSync(path.join(testing, `registrar-record-filters-${type}.html`), 'utf8'));
            await page.setContent(markup);
            await page.evaluate(dark => {
                document.body.classList.toggle('dtc-dark', dark);
                const promotion = document.querySelector('#promotion_eligible');
                if (promotion) promotion.value = '1';
                document.querySelector('[data-dtc-clear]').hidden = false;
            }, dark);
            await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important}' });
            const controls = await page.locator('#recordsFilterPanel input, #recordsFilterPanel select').all();
            const boxes = await Promise.all(controls.map(el => el.boundingBox()));
            for (let i = 0; i < boxes.length; i++) for (let j = i + 1; j < boxes.length; j++) {
                if (Math.abs(boxes[i].y - boxes[j].y) < 20) assert.ok(Math.abs(boxes[i].y - boxes[j].y) < 1, `${type}/${width}: controls ${i}/${j} in row align: ${JSON.stringify(boxes)}`);
            }
            for (const control of controls) assert.ok((await control.boundingBox()).width >= 180, `${type}/${width}: filter has room for label`);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${type}/${width}: no horizontal overflow`);
            const actions = await page.locator('.dtc-fl-actions').boundingBox();
            assert.ok(actions.y >= Math.max(...boxes.map(box => box.y + box.height)), `${type}/${width}: actions have their own row`);
            if (type === 'students') assert.equal(await page.locator('#promotion_eligible option:checked').textContent(), 'For review');
            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            const apply = page.getByRole('button', { name: 'Apply', exact: true });
            await apply.scrollIntoViewIfNeeded();
            assert.ok(await apply.evaluate(el => {
                const box = el.getBoundingClientRect();
                const footerTop = document.querySelector('.main-footer').getBoundingClientRect().top;
                return box.bottom <= footerTop && el.contains(document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2));
            }), `${type}/${width}: Apply can clear fixed footer and remains clickable`);
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.screenshot({ path: path.join(testing, `registrar-record-filters-${type}-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.close();
        }
        console.log('PASS: 16 full-shell filter cases: aligned controls, readable promotion label, separate actions and no overflow.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
