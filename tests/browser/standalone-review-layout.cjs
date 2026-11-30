// Representative review/payment content in the saved full Blade shell.
// Generate the shell with RegistrarWorkspaceLayoutTest before running this check.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');

(async () => {
    const source = fs.readFileSync(path.join(testing, 'registrar-record-filters-students.html'), 'utf8');
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const type of ['review', 'payment']) for (const width of [320, 768, 1280]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 836 } });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet'
                    && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) return route.fulfill({ path: asset, contentType: 'text/css' });
                return route.abort();
            });
            const markup = await page.evaluate(({ source, type }) => {
                const doc = new DOMParser().parseFromString(source, 'text/html');
                doc.querySelectorAll('script').forEach(el => el.remove());
                doc.querySelector('.preloader')?.remove();
                doc.body.classList.remove('sidebar-open');
                doc.querySelector('.content-header .container-fluid').innerHTML = '<div class="dtc-page-header d-flex justify-content-between"><h4>Review enrollment</h4><a class="btn btn-secondary" href="#">Back to list</a></div>';
                doc.querySelector('.content > .container-fluid').innerHTML = `<div class="${type === 'review' ? 'registrar-workspace' : ''}"><div class="card dtc-review-standalone"><div class="dtc-review-header"><div class="dtc-review-identity"><span class="dtc-review-avatar">JD</span><div class="dtc-review-identity-copy"><h2 class="dtc-review-name">Juan Dela Cruz</h2><p class="dtc-review-email">long.student.email@example.edu.ph</p></div></div><div class="dtc-review-header-right"><span class="dtc-status-badge is-success">Enrolled &amp; Paid</span><a class="btn btn-primary" href="#">View COR</a><button class="dtc-review-close">Close</button></div></div><div class="dtc-review-body">${Array.from({ length: 12 }, (_, i) => '<p style="padding:24px 0">SUB' + i + ' — Introduction to Criminology</p>').join('')}<button class="btn btn-primary" id="last-action">Back to list</button></div></div></div>`;
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, { source, type });
            await page.setContent(markup);
            await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important}' });
            await page.evaluate(dark => {
                document.body.classList.toggle('dtc-dark', dark);
                // AdminLTE normally settles tablet sidebar state during startup.
                document.body.classList.toggle('sidebar-collapse', innerWidth < 992);
            }, dark);
            const card = await page.locator('.dtc-review-standalone').boundingBox();
            const header = await page.locator('.content-header .container-fluid').boundingBox();
            assert.ok(Math.abs(card.x - header.x) < 1 && Math.abs(card.width - header.width) < 1, `${type}/${width}: shared container edges`);
            assert.equal(await page.locator('.dtc-review-close').isVisible(), false);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${type}/${width}: no overflow`);
            await page.screenshot({ path: path.join(testing, `standalone-${type}-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            const action = await page.locator('#last-action').boundingBox();
            const footer = await page.locator('.main-footer').boundingBox();
            assert.ok(action.y + action.height <= footer.y, `${type}/${width}: final control clears footer`);
            await page.locator('#last-action').click({ timeout: 2000 });
            await page.close();
        }
        console.log('PASS: 12 standalone full-shell fixture cases; aligned edges, no overflow, final action clickable above footer.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
