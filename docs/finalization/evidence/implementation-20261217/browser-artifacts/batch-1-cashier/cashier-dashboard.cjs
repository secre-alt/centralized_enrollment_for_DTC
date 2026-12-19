// Run only through CashierDashboardBrowserTest and its disposable database/server.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;

assert.equal(process.env.APP_ENV, 'testing');
assert.equal(process.env.DB_DATABASE, 'dtc_testing');
const base = process.env.BROWSER_BASE_URL;
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
const output = process.env.BROWSER_OUTPUT;
const results = [], errors = [];

(async () => {
    const browser = await chromium.launch({ channel: process.env.BROWSER_CHANNEL || 'msedge', headless: true });
    try {
        const context = await browser.newContext({ reducedMotion: 'reduce' });
        const page = await context.newPage();
        page.setDefaultTimeout(20000);
        page.setDefaultNavigationTimeout(60000);
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(base + '/login', { waitUntil: 'domcontentloaded' });
        await page.locator('input[name="email"]:visible').fill(process.env.BROWSER_CASHIER_EMAIL);
        await page.locator('input[name="password"]:visible').fill(process.env.BROWSER_PASSWORD);
        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('form:has(input[name="password"]) button[type="submit"]').click(),
        ]);
        assert.equal(new URL(page.url()).pathname, '/cashier/dashboard');
        await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden({ timeout: 30000 });

        for (const theme of ['light', 'dark']) {
            for (const width of [320, 375, 430, 768, 1366, 1920]) {
                await page.setViewportSize({ width, height: 900 });
                await page.evaluate(theme => {
                    localStorage.setItem('dtc-ems-theme', theme);
                    if (typeof applyDtcTheme === 'function') applyDtcTheme(theme);
                    else document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
                }, theme);
                await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
                for (const [name, status] of [['Pending Unknown', 'Pending'], ['Pending Legacy', 'Pending'], ['Rejected Legacy', 'Rejected']]) {
                    const row = page.locator('table.dashboard-summary-table tr').filter({ hasText: name });
                    await expect(row).toHaveCount(1);
                    const cells = row.locator('td');
                    await expect(cells.nth(0)).toHaveText('\u2014');
                    await expect(cells.nth(3)).toHaveText('\u2014');
                    await expect(cells.nth(4)).toHaveText(status);
                }
                const lastAction = page.locator('.content-wrapper a[href]:visible').last();
                await lastAction.scrollIntoViewIfNeeded();
                await lastAction.click({ trial: true });
                await page.evaluate(() => scrollTo(0, 0));
                const prefix = `cashier-payments-${theme}-${width}`;
                await page.screenshot({ path: path.join(output, prefix + '.png'), fullPage: true });
                const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
                fs.writeFileSync(path.join(output, prefix + '-axe.json'), JSON.stringify(axe, null, 2));
                results.push({ theme, width, rows: 3, overflow: false, lastActionClickable: true,
                    screenshot: prefix + '.png', axe: prefix + '-axe.json', axeViolationCount: axe.violations.length });
                fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify({ results, errors }, null, 2));
            }
        }
        assert.deepEqual(errors, []);
        console.log(`PASS: ${results.length} live Cashier viewport/theme checks, three payment states each; axe findings retained separately.`);
    } finally {
        fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify({ results, errors }, null, 2));
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
