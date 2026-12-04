// Current Blade in an archived portal shell; in-memory events, no live financial requests.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing');
const shell = fs.readFileSync(path.join(directory, 'registrar-slots-add-errors.html'), 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const width of [320, 768, 1440]) for (const dark of [false, true]) for (const state of ['populated', 'empty']) {
            const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                return url.hostname === 'localhost' && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()
                    ? route.fulfill({ path: asset }) : route.abort();
            });
            await page.setContent(shell, { waitUntil: 'load' });
            await page.evaluate(({ header, content, width, dark }) => {
                document.querySelector('.preloader')?.remove(); document.documentElement.classList.add('dtc-pwa-ready');
                document.body.classList.toggle('dtc-dark', dark); document.body.classList.toggle('sidebar-collapse', width < 992); document.body.classList.remove('sidebar-open');
                document.querySelector('.content-header > .container-fluid').innerHTML = header;
                document.querySelector('.content > .container-fluid').innerHTML = content;
                document.querySelector('link[href*="registrar-slots.css"]')?.remove();
                const link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'http://localhost/css/payment-reports.css'; document.head.append(link);
            }, { header: fs.readFileSync(path.join(directory, `payment-reports-${state}-header.html`), 'utf8'), content: fs.readFileSync(path.join(directory, `payment-reports-${state}-content.html`), 'utf8'), width, dark });
            await page.addScriptTag({ path: path.join(root, 'public/js/payment-reports.js') });
            await page.addScriptTag({ path: path.join(root, 'public/vendor/lucide/lucide.min.js') });
            await page.evaluate(() => {
                lucide.createIcons();
                document.dispatchEvent(new Event('DOMContentLoaded'));
                window.submissions = [];
                document.getElementById('pr-filter-form').addEventListener('submit', event => {
                    if (event.defaultPrevented) return;
                    window.submissions.push(Object.fromEntries(new FormData(event.target))); event.preventDefault();
                });
            });
            await expect(page.locator('#pr-filter-hint')).toBeVisible();
            assert.equal(await page.locator('#pr-filter-form button:visible').count(), 0, 'No apply button with JavaScript');
            assert.equal(await page.locator('.pr-custom:visible').count(), 0);
            if (width < 360) assert.ok((await page.locator('#pr-type').boundingBox()).width >= 180, 'Narrow filter labels remain readable');
            const pdf = page.locator('a[href*="/reports/payments"]').filter({ hasText: 'Download PDF' });
            const appliedExport = await pdf.getAttribute('href');
            await page.locator('#pr-method').selectOption('cash');
            await page.locator('#pr-type').selectOption('documents');
            await expect.poll(() => page.evaluate(() => submissions.length)).toBe(1);
            assert.deepEqual(await page.evaluate(() => ({ type: submissions[0].type, method: submissions[0].method, datesExcluded: !('from' in submissions[0]) && !('to' in submissions[0]) })), { type: 'documents', method: 'cash', datesExcluded: true });
            assert.equal(await page.locator('#payment-reports').getAttribute('aria-busy'), 'true');
            await page.evaluate(() => document.getElementById('pr-filter-form').requestSubmit());
            assert.equal(await page.evaluate(() => submissions.length), 1, 'Duplicate submission blocked');
            assert.equal(await pdf.getAttribute('href'), appliedExport, 'Pending selections do not alter applied export filters');
            await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
            assert.equal(await page.locator('#payment-reports').getAttribute('aria-busy'), null);
            await expect(page.locator('#pr-method')).toHaveValue('gcash');
            await expect(page.locator('#pr-type')).toHaveValue('enrollment');
            await page.locator('#pr-period').selectOption('custom');
            await expect(page.locator('#pr-from')).toBeFocused();
            await page.locator('#pr-from').fill(''); await page.locator('#pr-from').dispatchEvent('change');
            await page.waitForTimeout(800);
            assert.equal(await page.evaluate(() => submissions.length), 1, 'Incomplete custom range waits');
            await page.locator('#pr-from').fill('2026-12-10'); await page.locator('#pr-from').dispatchEvent('change');
            await page.locator('#pr-to').fill('2026-12-01'); await page.locator('#pr-to').dispatchEvent('change');
            await page.waitForTimeout(800);
            assert.equal(await page.evaluate(() => submissions.length), 1, 'Reversed range waits');
            await expect(page.locator('#pr-filter-hint')).toContainText('End date');
            await page.locator('#pr-to').fill('2026-12-15'); await page.locator('#pr-to').dispatchEvent('change');
            await expect.poll(() => page.evaluate(() => submissions.length)).toBe(2);
            assert.equal(await page.evaluate(() => submissions[1].to), '2026-12-15');
            await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
            assert.ok(await page.locator('.pr-calculation').evaluate(el => !el.open));
            if (state === 'populated') {
                await expect(page.locator('.pr-net p')).toHaveText('-₱250.00');
                await expect(page.locator('.pr-warning')).toBeVisible();
                await expect(page.locator('#pr-chart-fallback')).toBeVisible();
                assert.ok(await page.locator('.pr-chart-data').evaluate(el => el.open));
                if (width < 768) assert.ok(await page.locator('.pr-chart-data table').evaluate(el => el.scrollWidth <= el.clientWidth + 1), 'Mobile chart data fits');
                await expect(page.locator('.pr-transactions .dtc-status-badge')).toHaveCount(2);
                await expect(page.locator('.pr-transactions th[scope="col"]')).toHaveCount(7);
                await expect(page.locator('.pr-verification')).toHaveCount(1);
                await expect(page.locator('.pr-verification')).toHaveText('Verified 2026-12-03 09:00:00');
                await expect(page.locator('.pr-transactions td[data-label="Payment"]').first()).toHaveText('EnrollmentGCash');
                await expect(page.locator('.pr-transactions td[data-label="Amount"]').last()).toHaveText('-₱750.00');
                if (width >= 1440) assert.ok(await page.locator('[aria-label="Payment report transactions"]').evaluate(el => el.scrollWidth <= el.clientWidth + 1), 'Desktop transactions fit without horizontal scrolling');
                assert.ok(await page.locator('.pr-transactions .dtc-status-badge').evaluateAll(badges => badges.every(badge => getComputedStyle(badge).whiteSpace === 'nowrap')), 'Event labels stay readable');
            } else await expect(page.locator('.pr-transactions .pr-empty')).toBeVisible();
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'No page overflow');
            if (width < 768) assert.ok(await page.locator('.pr-transactions').evaluate(el => el.scrollWidth <= el.clientWidth + 1), 'Mobile records fit');
            await page.locator('.pr-calculation summary').focus(); await page.keyboard.press('Enter');
            assert.ok(await page.locator('.pr-calculation').evaluate(el => el.open));
            await page.keyboard.press('Space');
            await page.evaluate(() => scrollTo(0, document.documentElement.scrollHeight));
            const last = page.locator('.pr-transactions tr').last();
            assert.ok(await last.evaluate(el => el.getBoundingClientRect().bottom <= document.querySelector('.main-footer').getBoundingClientRect().top + 1), 'Final record clears footer');
            await page.evaluate(() => { document.getElementById('pr-filter-form').reset(); window.dispatchEvent(new Event('pageshow')); document.activeElement.blur(); scrollTo(0, 0); });
            await page.screenshot({ path: path.join(directory, `payment-report-ui-${width}-${dark ? 'dark' : 'light'}-${state}.png`), fullPage: true });
            await page.close();
        }
        const fallback = await browser.newPage({ javaScriptEnabled: false });
        await fallback.setContent(fs.readFileSync(path.join(directory, 'payment-reports-empty-content.html'), 'utf8'));
        await expect(fallback.getByRole('button', { name: 'Apply filters' })).toBeVisible();
        await expect(fallback.locator('#pr-filter-form')).toHaveAttribute('method', 'GET');
        await fallback.close();
        console.log('PASS: 12 full-shell report fixtures plus no-JavaScript fallback; automatic/combined filters, custom date validation, duplicates, back navigation, export scope, empty/negative totals, fallback data, keyboard, overflow and footer clearance.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
