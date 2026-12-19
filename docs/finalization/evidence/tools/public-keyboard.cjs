// Read-only live keyboard probe. Never forwards a mutation request.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const output = path.resolve(__dirname, '../public-keyboard');
fs.mkdirSync(output, { recursive: true });
const records = [], failures = [], blocked = [];
let browser;
async function tabTo(page, selector) {
    for (let index = 0; index < 40; index++) {
        await page.keyboard.press('Tab');
        if (await page.evaluate(selector => document.activeElement.matches(selector), selector)) return;
    }
    throw Error('Keyboard could not reach ' + selector);
}
(async () => {
    browser = await chromium.launch({ channel: 'msedge', headless: true });
    for (const theme of ['light', 'dark']) {
        for (const width of [320, 375, 430, 768, 1366, 1920]) {
            const context = await browser.newContext({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
            await context.route('**/*', route => {
                if (!['GET', 'HEAD'].includes(route.request().method())) {
                    blocked.push({ method: route.request().method(), path: new URL(route.request().url()).pathname });
                    return route.abort('blockedbyclient');
                }
                return route.continue();
            });
            const page = await context.newPage();
            await page.goto('http://127.0.0.1:8000/apply/status', { waitUntil: 'load' });
            await page.evaluate(theme => {
                if (typeof applyDtcTheme === 'function') applyDtcTheme(theme);
                document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
                document.body.classList.toggle('dtc-dark', theme === 'dark');
            }, theme);
            const mobile = await page.locator('#applicationNavbarToggle').isVisible();
            if (mobile) {
                await tabTo(page, '#applicationNavbarToggle');
                await page.keyboard.press('Enter');
                await expect(page.locator('#applicationNavbarToggle')).toHaveAttribute('aria-expanded', 'true');
            }
            await tabTo(page, '[data-signin-modal="trigger"]');
            await page.evaluate(() => { window.auditSignInTrigger = document.activeElement; });
            await page.keyboard.press('Enter');
            await expect(page.locator('#dtcSignInModal')).toBeVisible();
            await expect.poll(() => page.evaluate(() => document.getElementById('dtcSignInModal').contains(document.activeElement))).toBe(true);
            for (const key of ['Tab', 'Shift+Tab']) {
                for (let count = 0; count < 20; count++) {
                    await page.keyboard.press(key);
                    assert.equal(await page.evaluate(() => document.getElementById('dtcSignInModal').contains(document.activeElement)), true);
                }
            }
            await page.keyboard.press('Escape');
            await expect(page.locator('#dtcSignInModal')).toBeHidden();
            const result = await page.evaluate(() => ({
                focusRestored: document.activeElement === window.auditSignInTrigger,
                triggerVisible: !!window.auditSignInTrigger.getClientRects().length,
                activeTag: document.activeElement.tagName, activeId: document.activeElement.id,
                mobileExpanded: document.getElementById('applicationNavbarToggle').getAttribute('aria-expanded'),
            }));
            records.push({ theme, width, mobile, ...result });
            if (!result.focusRestored) failures.push({ theme, width, issue: 'Focus did not return to the sign-in opener after Escape.' });
            await page.screenshot({ path: path.join(output, `${theme}-${width}-after-escape.png`), fullPage: true });
            fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify({ records, failures, blocked }, null, 2));
            await context.close();
        }
    }
    assert.equal(blocked.length, 0, 'No mutation was attempted by this probe.');
    assert.equal(failures.length, 0, JSON.stringify(failures));
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => { await browser?.close(); });
