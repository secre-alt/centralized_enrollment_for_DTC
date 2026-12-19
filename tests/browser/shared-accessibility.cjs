// Real authenticated pages on the guarded disposable-database HTTP fixture.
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
const pages = {
    admin: ['/admin/dashboard','/profile','/admin/programs','/admin/timetables','/staff/entrance-examinations'],
    registrar: ['/registrar/dashboard','/profile','/registrar/imports','/registrar/applications','/registrar/students','/registrar/appointments/services','/staff/entrance-examinations'],
    cashier: ['/cashier/dashboard','/profile'],
    student: ['/portal/dashboard','/portal/profile'],
    alumni: ['/portal/dashboard','/portal/profile'],
    new_applicant: ['/portal/dashboard','/portal/profile'],
};
const result = { states: [], defects: [], errors: [] };
const save = () => fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify(result, null, 2));
let browser;

(async () => {
    browser = await chromium.launch({ channel: process.platform === 'win32' ? 'msedge' : 'chromium', headless: true });
    for (const [role, urls] of Object.entries(pages)) {
        const context = await browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce' });
        const page = await context.newPage();
        page.setDefaultTimeout(15000);
        page.setDefaultNavigationTimeout(60000);
        page.on('pageerror', error => result.errors.push({ role, message: error.message }));
        await page.goto(base + '/login', { waitUntil: 'domcontentloaded' });
        await page.locator('#modal_email').fill(`accessibility-${role}@example.test`);
        await page.locator('#modal_password').fill(process.env.BROWSER_PASSWORD);
        await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), page.locator('#dtcSignInForm button[type="submit"]').click()]);
        assert.ok(!new URL(page.url()).pathname.includes('login'), role + ' login');
        for (const url of urls) {
            const response = await page.goto(base + url, { waitUntil: 'domcontentloaded' });
            assert.equal(response.status(), 200, role + ': ' + url);
            assert.equal(new URL(page.url()).pathname, url, 'Unexpected route redirect');
            await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden({ timeout: 30000 });
            for (const theme of ['light', 'dark']) {
                for (const width of [320, 375, 430, 768, 1366, 1920]) {
                    await page.setViewportSize({ width, height: 900 });
                    await page.evaluate(theme => {
                        localStorage.setItem('dtc-ems-theme', theme);
                        if (typeof applyDtcTheme === 'function') applyDtcTheme(theme);
                        document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
                        document.body.classList.toggle('dtc-dark', theme === 'dark');
                        document.body.classList.toggle('dark-mode', theme === 'dark');
                    }, theme);
                    await page.evaluate(() => document.fonts.ready);
                    await page.evaluate(async () => {
                        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
                        await Promise.allSettled(document.getAnimations().filter(animation =>
                            animation.effect?.getComputedTiming().iterations !== Infinity).map(animation => animation.finished));
                    });
                    const state = { role, url, theme, width, checks: [] };
                    const check = (condition, name, details) => {
                        state.checks.push({ name, pass: !!condition });
                        if (!condition) result.defects.push({ role, url, theme, width, name, details });
                    };
                    const sidebar = page.locator('.main-sidebar');
                    check(await sidebar.locator('ul.nav-sidebar').getAttribute('role') !== 'menu', 'ordinary-sidebar-list');
                    check(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'no-document-overflow');
                    for (const action of await page.locator('.content-header .dtc-header-btn').all()) {
                        const label = (await action.locator('.dtc-header-btn-label').textContent()).trim();
                        const name = await action.getAttribute('aria-label');
                        // The existing compact style hides the visual label; the action still needs its full name.
                        check(!!name && name.toLocaleLowerCase().includes(label.toLocaleLowerCase()), 'compact-action-name', { expected: label, actual: name });
                    }
                    if (url.endsWith('/dashboard')) {
                        const menu = page.locator('#dtcSidebarProfileToggle');
                        if (width < 992) {
                            await page.locator('[data-widget="pushmenu"]').first().click();
                            await expect(menu).toBeInViewport();
                        }
                        const name = await page.locator('.dtc-sidebar-user-name').textContent();
                        const roleName = await page.locator('.dtc-sidebar-user-role').textContent();
                        const naming = await menu.evaluate(button => (button.getAttribute('aria-labelledby') || '').split(/\s+/)
                            .map(id => document.getElementById(id)?.textContent.trim() || '').join(' ').trim());
                        check(naming.includes(name.trim()) && naming.includes(roleName.trim()), 'account-visible-label-reference', { visible: name.trim() + ' ' + roleName.trim(), labelledby: naming });
                        await expect(menu).toHaveAccessibleName(naming);
                        const group = sidebar.locator('.has-treeview > .nav-link').first();
                        if (await group.count()) {
                            const expanded = await group.getAttribute('aria-expanded');
                            await group.focus();
                            await group.press('Space');
                            await expect(group).toHaveAttribute('aria-expanded', expanded === 'true' ? 'false' : 'true');
                            await page.waitForFunction(() => !window.jQuery('.nav-treeview').is(':animated'));
                            await group.press('Enter');
                            await expect(group).toHaveAttribute('aria-expanded', expanded);
                            await page.waitForFunction(() => !window.jQuery('.nav-treeview').is(':animated'));
                            state.checks.push({ name: 'sidebar-group-space-enter', pass: true });
                        }
                        await menu.focus();
                        await menu.press('Space');
                        await expect(menu).toHaveAttribute('aria-expanded', 'true');
                        await page.keyboard.press('Escape');
                        await expect(menu).toHaveAttribute('aria-expanded', 'false');
                        await expect(menu).toBeFocused();
                        if (width < 992) {
                            await expect(page.locator('#sidebar-overlay')).toBeVisible();
                            await page.mouse.click(width - 8, 450);
                            await expect(page.locator('body')).not.toHaveClass(/sidebar-open/);
                        }
                        const avatarLink = page.locator('.dtc-welcome-avatar-link');
                        await avatarLink.click({ trial: true });
                        await page.locator('.dtc-avatar-camera-badge').click({ trial: true });
                        state.checks.push({ name: 'avatar-controls-pointer-clearance', pass: true });
                    }
                    if (url.endsWith('/profile')) {
                        const controls = page.locator('.ps-pw-toggle');
                        assert.equal(await controls.count(), 3);
                        for (const control of await controls.all()) {
                            const bounds = await control.boundingBox();
                            check(bounds.width >= 44 && bounds.height >= 44, 'password-toggle-target', bounds);
                            const target = await control.getAttribute('data-target');
                            const input = page.locator('#' + target);
                            await control.focus();
                            await control.press('Space');
                            await expect(input).toHaveAttribute('type', 'text');
                            await control.press('Space');
                            await expect(input).toHaveAttribute('type', 'password');
                            const spacing = await input.evaluate(input => {
                                const style = getComputedStyle(input);
                                const button = input.parentElement.querySelector('.ps-pw-toggle').getBoundingClientRect();
                                const rect = input.getBoundingClientRect();
                                return { padding: parseFloat(style.paddingRight), reserved: rect.right - button.left };
                            });
                            check(spacing.padding >= spacing.reserved, 'password-text-clearance', spacing);
                        }
                        await page.locator('#passwordForm button[type="submit"]').click({ trial: true });
                    }
                    if (url === '/admin/programs') {
                        const decoration = await page.locator('.content-header a[href$="/admin/timetables"]').evaluate(node => getComputedStyle(node).textDecorationLine);
                        check(decoration.includes('underline'), 'inline-link-non-color-distinction', decoration);
                    }
                    const prefix = `${role}-${url.replaceAll('/', '_')}-${theme}-${width}`;
                    const axe = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
                    fs.writeFileSync(path.join(output, prefix + '-axe.json'), JSON.stringify(axe, null, 2));
                    state.manualDispositions = [];
                    const unresolved = [];
                    for (const rule of axe.violations) {
                        const nodes = [];
                        for (const node of rule.nodes) {
                            const selector = node.target.length === 1 ? node.target[0] : null;
                            if (rule.id === 'label-content-name-mismatch' &&
                                ['#dtcSidebarProfileToggle', '.dtc-welcome-avatar-link'].includes(selector)) {
                                const control = page.locator(selector);
                                const avatar = control.locator('.dtc-user-avatar[aria-hidden="true"]');
                                assert.equal(await avatar.count(), 1);
                                assert.ok((await avatar.textContent()).trim(), 'Decorative initials must be present for this disposition');
                                if (selector === '.dtc-welcome-avatar-link') {
                                    await expect(control).toHaveAccessibleName('Open profile settings');
                                } else {
                                    const expected = await page.locator('#dtcSidebarUserName').textContent() + ' ' +
                                        await page.locator('#dtcSidebarUserRole').textContent();
                                    await expect(control).toHaveAccessibleName(expected.trim());
                                }
                                // Symbolic initials are decorative; keep the raw warning and verify the functional label.
                                state.manualDispositions.push({ rule: rule.id, target: selector,
                                    reason: 'Decorative avatar initials; functional accessible name separately asserted. See batch-2b-naming-triage.md.' });
                            } else nodes.push({ target: node.target, summary: node.failureSummary });
                        }
                        if (nodes.length) unresolved.push({ id: rule.id, nodes });
                    }
                    check(unresolved.length === 0, 'axe-no-unresolved-violations', unresolved);
                    state.axeViolations = axe.violations.length;
                    state.unresolvedAxeViolations = unresolved.length;
                    state.documentColors = await page.evaluate(() => ({ html: document.documentElement.className, body: document.body.className,
                        bodyColor: getComputedStyle(document.body).color, text: getComputedStyle(document.body).getPropertyValue('--dtc-text').trim() }));
                    await page.screenshot({ path: path.join(output, prefix + '.png'), fullPage: true });
                    result.states.push(state);
                    save();
                }
            }
        }
        await context.close();
    }
    assert.equal(result.states.length, 240);
    assert.deepEqual(result.errors, [], 'Browser JavaScript errors');
    assert.equal(result.defects.length, 0, 'Shared accessibility defects remain; see results.json and raw axe scans.');
    console.log('PASS: 240 authenticated states; raw axe retained, no unresolved violations after documented decorative-initial review; named actions, sidebar/account keyboard, profile targets and inline-link distinction.');
})().catch(error => { console.error(error.stack); process.exitCode = 1; }).finally(async () => { save(); await browser?.close(); });
