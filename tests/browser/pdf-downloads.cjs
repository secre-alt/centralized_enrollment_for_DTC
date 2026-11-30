// Saved full Blade shell with the new academic PDF action inserted from source.
// PDF previews use the generated print HTML; they are not screenshots of PDF files.
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const shell = fs.readFileSync(path.join(testing, 'academic-record-registrar-populated.html'), 'utf8');
        const source = fs.readFileSync(path.join(root, 'resources/views/registrar/students/show.blade.php'), 'utf8');
        const action = source.match(/<a[^>]+href="\{\{ route\('registrar.students.pdf'.*?<\/a>/)[0].replace(/href="[^"]+"/, 'href="/summary.pdf"');
        for (const width of [320, 768, 1280]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 836 } });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet'
                    && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) return route.fulfill({ path: asset, contentType: 'text/css' });
                return route.abort();
            });
            const markup = await page.evaluate(({ shell, action }) => {
                const doc = new DOMParser().parseFromString(shell, 'text/html');
                doc.querySelectorAll('script').forEach(el => el.remove());
                doc.querySelector('.preloader')?.remove();
                doc.body.classList.remove('sidebar-open');
                doc.querySelector('.record-heading-actions').insertAdjacentHTML('beforeend', action);
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, { shell, action });
            await page.setContent(markup);
            await page.addStyleTag({ content: '*,*::before,*::after{animation:none!important;transition:none!important}' });
            await page.evaluate(dark => {
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.toggle('sidebar-collapse', innerWidth < 992);
            }, dark);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${width}: no horizontal overflow`);
            const button = page.getByRole('link', { name: 'Download summary PDF' });
            assert.ok((await button.boundingBox()).height >= 44);
            await button.click({ trial: true });
            await page.screenshot({ path: path.join(testing, `pdf-download-action-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.evaluate(() => {
                const modal = document.createElement('div');
                modal.className = 'modal show';
                modal.style.display = 'block';
                modal.innerHTML = '<div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2>Receipt</h2></div><div class="modal-body">Verified payment receipt</div><div class="dtc-review-footer dtc-receipt-footer"><div class="dtc-review-footer-default"><div class="dtc-review-footer-right"><a class="dtc-btn dtc-btn-secondary" href="/receipt.pdf">Download PDF</a><button type="button" class="dtc-btn dtc-btn-primary">Print Receipt</button></div></div></div></div></div>';
                document.body.appendChild(modal);
            });
            for (const control of await page.locator('.modal .dtc-review-footer-right > *').all()) {
                const box = await control.boundingBox();
                assert.ok(box.x >= 0 && box.x + box.width <= width + 1, `${width}: receipt action fits viewport`);
                assert.ok(box.height >= 44, `${width}: receipt action height`);
                await control.click({ trial: true });
            }
            await page.screenshot({ path: path.join(testing, `pdf-receipt-actions-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.close();
        }
        for (const name of ['receipt', 'academic', 'appointment', 'timetable-empty', 'timetable-populated']) {
            const page = await browser.newPage({ viewport: { width: name.startsWith('timetable') ? 1123 : 794, height: 1123 } });
            await page.setContent(fs.readFileSync(path.join(testing, 'pdf-downloads', name + '.html'), 'utf8'));
            await page.screenshot({ path: path.join(testing, 'pdf-downloads', name + '-preview.png'), fullPage: true });
            await page.close();
        }
        console.log('PASS: 6 full-shell academic action fixtures, 6 receipt action fixtures and 5 print-HTML previews.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
