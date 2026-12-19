// Run through PublicFeedbackBrowserTest with its disposable database and HTTP server.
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
const results = { keyboard: [], feedback: [], errors: [], authentication_completed: false };
const widths = [320, 375, 430, 768, 1366, 1920];
let browser;
let page;
const save = () => fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify(results, null, 2));

async function appearance(theme, width) {
    await page.setViewportSize({ width, height: 900 });
    await page.evaluate(theme => {
        localStorage.setItem('dtc-ems-theme', theme);
        document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
        document.body.classList.toggle('dtc-dark', theme === 'dark');
        document.body.classList.toggle('dark-mode', theme === 'dark');
    }, theme);
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
}

async function tabTo(selector) {
    for (let attempt = 0; attempt < 60; attempt++) {
        if (await page.evaluate(selector => document.activeElement?.matches(selector), selector)) return;
        await page.keyboard.press('Tab');
    }
    assert.fail(`Keyboard could not reach ${selector}`);
}

async function openByKeyboard() {
    if (await page.locator('.public-navbar-toggle').isVisible()) {
        await tabTo('.public-navbar-toggle');
        await page.keyboard.press('Enter');
        await tabTo('.public-mobile-nav [data-signin-modal="trigger"]');
    } else {
        await tabTo('.public-navbar-container [data-signin-modal="trigger"]');
    }
    await page.keyboard.press('Enter');
    await expect(page.locator('#dtcSignInModal')).toBeVisible();
    await expect.poll(() => page.evaluate(() => document.querySelector('#dtcSignInModal').contains(document.activeElement))).toBe(true);
}

async function trap() {
    for (const key of ['Tab', 'Shift+Tab']) {
        for (let index = 0; index < 20; index++) {
            await page.keyboard.press(key);
            assert.ok(await page.evaluate(() => document.querySelector('#dtcSignInModal').contains(document.activeElement)), 'Dialog focus escaped');
        }
    }
}

async function assertFocusReturned() {
    await expect(page.locator('#dtcSignInModal')).toBeHidden();
    const state = await page.evaluate(() => {
        const active = document.activeElement;
        return { visible: active !== document.body && active.getClientRects().length > 0,
            navigation: active.matches('.public-navbar-toggle, [data-signin-modal="trigger"]') };
    });
    assert.deepEqual(state, { visible: true, navigation: true });
}

async function feedback(surface, selector) {
    for (const theme of ['light', 'dark']) {
        for (const width of widths) {
            await appearance(theme, width);
            const element = page.locator(selector);
            await expect(element).toBeVisible();
            const contrast = await element.evaluate(element => {
                const channels = value => value.match(/[\d.]+/g).map(Number);
                const foreground = getComputedStyle(element).color;
                let parent = element;
                let background;
                while (parent) {
                    background = getComputedStyle(parent).backgroundColor;
                    const values = channels(background);
                    if (values.length === 3 || values[3] === 1) break;
                    if (values[3] !== 0) throw new Error('Unexpected translucent feedback background');
                    parent = parent.parentElement;
                }
                if (!parent) throw new Error('Feedback has no opaque background');
                const luminance = color => channels(color).slice(0, 3).map(value => {
                    value /= 255;
                    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
                }).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
                const values = [luminance(foreground), luminance(background)].sort((a, b) => a - b);
                return { foreground, background, ratio: (values[1] + 0.05) / (values[0] + 0.05) };
            });
            assert.ok(contrast.ratio >= 4.5, JSON.stringify({ surface, theme, width, contrast }));
            const prefix = `${surface}-${theme}-${width}`;
            const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
            fs.writeFileSync(path.join(output, prefix + '-axe.json'), JSON.stringify(axe, null, 2));
            const affectedContrast = axe.violations.filter(rule => rule.id === 'color-contrast').flatMap(rule => rule.nodes)
                .filter(node => node.target.some(target => String(target).includes(surface === 'modal' ? 'dtc-modal-error' : surface === 'inline' ? 'alert-danger' : 'dtc-toast-message')));
            assert.deepEqual(affectedContrast, [], 'Affected feedback still fails axe contrast');
            await page.screenshot({ path: path.join(output, prefix + '.png'), fullPage: true });
            results.feedback.push({ surface, theme, width, contrast, axeViolationCount: axe.violations.length });
            save();
        }
    }
}

(async () => {
    browser = await chromium.launch({ channel: process.platform === 'win32' ? 'msedge' : 'chromium', headless: true });
    const context = await browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce' });
    page = await context.newPage();
    page.setDefaultTimeout(15000);
    page.setDefaultNavigationTimeout(60000);
    page.on('pageerror', error => results.errors.push(error.message));
    await page.goto(base + '/apply/status', { waitUntil: 'domcontentloaded' });
    for (const [surface, url] of [['status', '/apply/examination'], ['landing', '/']]) {
        for (const theme of ['light', 'dark']) {
            for (const width of widths) {
                await appearance(theme, width);
                await page.goto(base + url, { waitUntil: 'domcontentloaded' });
                await appearance(theme, width);
                await expect(page.locator('#dtcSignInModal')).toBeHidden();
                if (surface === 'status') {
                    await expect(page.locator('.alert-danger.status-error')).toContainText('private examination session');
                    await expect(page.locator('.dtc-modal-error')).toHaveCount(0);
                    await page.locator('.status-submit-btn').click({ trial: true });
                }
                await openByKeyboard();
                await trap();
                await page.keyboard.press('Escape');
                await assertFocusReturned();
                await openByKeyboard();
                await page.setViewportSize({ width: width < 992 ? 1366 : 375, height: 900 });
                await page.keyboard.press('Escape');
                await assertFocusReturned();
                await appearance(theme, width);
                await openByKeyboard();
                await page.locator('.dtc-modal-backdrop').click({ position: { x: 2, y: 2 } });
                await assertFocusReturned();
                const screenshot = `keyboard-${surface}-${theme}-${width}.png`;
                await page.screenshot({ path: path.join(output, screenshot), fullPage: true });
                results.keyboard.push({ surface, theme, width, forwardTabs: 20, reverseTabs: 20, escape: true, resize: true, backdrop: true, screenshot });
                save();
            }
        }
    }
    await page.goto(base + '/apply/status', { waitUntil: 'domcontentloaded' });
    await page.locator('#reference_no').fill('APP-NOT-FOUND');
    await page.locator('#email').fill('unknown@example.test');
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('.status-submit-btn').click()]);
    await expect(page.locator('#dtcSignInModal')).toBeHidden();
    await expect(page.locator('.dtc-modal-error')).toHaveCount(0);
    await feedback('inline', '.alert-danger.status-error');
    await page.evaluate(() => window.dtcToast.error('Error feedback remains readable.', { title: 'Check your input', duration: 0 }));
    await feedback('toast', '.dtc-toast.is-error .dtc-toast-message');
    await page.locator('.dtc-toast.is-error .dtc-toast-close').click();
    await expect(page.locator('.dtc-toast.is-error')).toHaveCount(0);
    await openByKeyboard();
    await page.locator('#modal_email').fill('unknown@example.test');
    await page.locator('#modal_password').fill('Incorrect-password-123!');
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#dtcSignInForm button[type="submit"]').click()]);
    await expect(page.locator('.dtc-modal-error')).toContainText('Invalid email or password.');
    await expect(page.locator('.alert-danger.status-error')).toHaveCount(0);
    await expect(page.locator('#modal_password')).toHaveValue('');
    await feedback('modal', '.dtc-modal-error');
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#dtcSignInForm button[type="submit"]').click()]);
    await expect(page.locator('.dtc-modal-error')).toContainText('password field is required');
    await expect(page.locator('.alert-danger.status-error')).toHaveCount(0);
    await page.locator('#modal_email').fill(process.env.BROWSER_STUDENT_EMAIL);
    await page.locator('#modal_password').fill(process.env.BROWSER_PASSWORD);
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#dtcSignInForm button[type="submit"]').click()]);
    assert.equal(new URL(page.url()).pathname, '/portal/dashboard');
    const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
    const logout = await page.request.post(base + '/logout', { form: { _token: token } });
    assert.ok(logout.ok());
    await page.goto(base + '/apply/status', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('#dtcSignInModal')).toBeHidden();
    await expect(page.locator('.dtc-modal-error')).toHaveCount(0);
    results.authentication_completed = true;
    assert.deepEqual(results.errors, [], 'Browser JavaScript errors');
    console.log('PASS: 24 live keyboard/resize/backdrop states, 36 feedback contrast/axe states, rejected/invalid/successful sign-in and real-CSRF logout.');
})().catch(error => { console.error(error.stack); process.exitCode = 1; }).finally(async () => {
    save();
    await browser?.close();
});
