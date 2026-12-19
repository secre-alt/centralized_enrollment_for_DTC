// Real rejected profile-password actions; use the guarded synthetic six-role fixture.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
assert.equal(process.env.APP_ENV, 'testing');
assert.equal(process.env.DB_DATABASE, 'dtc_testing');
const base = process.env.BROWSER_BASE_URL, output = process.env.BROWSER_OUTPUT;
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
const results = { states: [], errors: [], defects: [] };
const save = () => fs.writeFileSync(path.join(output, 'profile-errors-results.json'), JSON.stringify(results, null, 2));
let browser;
(async () => {
    browser = await chromium.launch({ channel: process.platform === 'win32' ? 'msedge' : 'chromium', headless: true });
    for (const role of ['admin','registrar','cashier','student','alumni','new_applicant']) {
        const context = await browser.newContext({ viewport: { width: 1366, height: 900 }, reducedMotion: 'reduce' });
        const page = await context.newPage();
        page.setDefaultTimeout(15000);
        page.setDefaultNavigationTimeout(60000);
        page.on('pageerror', error => results.errors.push({ role, message: error.message }));
        await page.goto(base + '/login', { waitUntil: 'load' });
        await page.locator('#modal_email').fill(`browser-${role}@example.test`);
        await page.locator('#modal_password').fill(process.env.BROWSER_PASSWORD);
        await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('#dtcSignInForm button[type="submit"]').click()]);
        const profile = ['admin','registrar','cashier'].includes(role) ? '/profile' : '/portal/profile';
        assert.equal((await page.goto(base + profile, { waitUntil: 'load' })).status(), 200);
        await page.locator('#current_password').fill(process.env.BROWSER_PASSWORD + '-incorrect');
        await page.locator('#password').fill(process.env.BROWSER_PASSWORD + '-new');
        await page.locator('#password_confirmation').fill(process.env.BROWSER_PASSWORD + '-new');
        await Promise.all([page.waitForNavigation({ waitUntil: 'load' }), page.locator('#passwordForm button[type="submit"]').click()]);
        assert.equal(new URL(page.url()).pathname, profile);
        await expect(page.locator('.dtc-alert-danger')).toBeVisible();
        await expect(page.locator('#current_password')).toHaveClass(/is-invalid/);
        for (const id of ['current_password','password','password_confirmation']) await expect(page.locator('#' + id)).toHaveValue('');
        for (const theme of ['light','dark']) for (const width of [320,375,430,768,1366,1920]) {
            await page.setViewportSize({ width, height: 900 });
            await page.evaluate(theme => {
                localStorage.setItem('dtc-ems-theme', theme);
                applyDtcTheme(theme);
                document.body.classList.toggle('dark-mode', theme === 'dark');
            }, theme);
            await page.evaluate(async () => {
                await document.fonts.ready;
                await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
                await Promise.allSettled(document.getAnimations().filter(a => a.effect?.getComputedTiming().iterations !== Infinity).map(a => a.finished));
            });
            const measurements = [];
            for (const control of await page.locator('.ps-pw-toggle').all()) {
                const rect = await control.boundingBox();
                assert.ok(rect.width >= 44 && rect.height >= 44);
                const input = page.locator('#' + await control.getAttribute('data-target'));
                await control.focus();
                await control.press('Space');
                await expect(input).toHaveAttribute('type','text');
                await control.press('Space');
                await expect(input).toHaveAttribute('type','password');
                measurements.push(rect);
            }
            await page.locator('#passwordForm button[type="submit"]').click({ trial: true });
            const prefix = `profile-errors-${role}-${theme}-${width}`;
            const axe = await new AxeBuilder({ page }).include('#passwordForm').include('.dtc-alert-danger')
                .withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
            fs.writeFileSync(path.join(output,prefix+'-axe.json'),JSON.stringify(axe,null,2));
            if (axe.violations.length) results.defects.push({role,theme,width,rules:axe.violations.map(rule=>({id:rule.id,nodes:rule.nodes.map(node=>({target:node.target,summary:node.failureSummary}))}))});
            await page.screenshot({path:path.join(output,prefix+'.png'),fullPage:true});
            results.states.push({role,theme,width,measurements,axeViolations:axe.violations.length});
            save();
        }
        await context.close();
    }
    assert.equal(results.states.length,72);
    assert.deepEqual(results.errors,[]);
    assert.deepEqual(results.defects,[],'Rejected profile-password accessibility defects; raw results retained.');
    console.log('PASS: six real rejected password actions, 72 error states, keyboard/targets/raw scoped axe; PHP separately verifies unchanged password hashes.');
})().catch(error=>{console.error(error.stack);process.exitCode=1;}).finally(async()=>{save();await browser?.close();});
