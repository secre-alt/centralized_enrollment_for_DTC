const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('assert');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const page = await browser.newPage();
        const fixture = open => `<div class="content-wrapper"><div class="tt-workspace"><div class="tt-start-options"><details class="tt-start-option" ${open ? 'open' : ''}><summary>Create manually</summary><div class="modal fade tt-create-modal" id="tt-create-modal" tabindex="-1" role="dialog" aria-labelledby="create-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 id="create-title">Create timetable draft</h5><button type="button" class="close" data-dismiss="modal" aria-label="Close">×</button></div><div class="modal-body"><form><input name="intent" value="manual" type="hidden"><div class="tt-grid">${['Program', 'Year level', 'Student group', 'Group size', 'Mode', 'Latest class end'].map(label => `<label>${label}<input class="form-control" required></label>`).join('')}</div><div class="tt-actions d-flex flex-wrap u-gap-8"><button type="button" class="dtc-btn dtc-btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="dtc-btn dtc-btn-primary">Create draft</button></div></form></div></div></div></div></details></div></div></div>`;
        const load = async open => {
            await page.setContent('<div class="wrapper"><nav class="main-header navbar">DTC Enrollment Management System</nav><aside class="main-sidebar sidebar-dark-primary">Timetables</aside>' + fixture(open) + '<footer class="main-footer"><div class="dtc-footer-content"><span>Danao Technological College</span><span>Centralized Enrollment Management System</span></div></footer></div>');
            for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/dtc-dark-global.css', 'public/css/dtc-search.css', 'public/css/utilities.css', 'public/css/responsive.css', 'public/css/timetables.css', 'public/css/dtc-layout.css', 'public/css/portal-modals.css', 'public/css/confirmation-dialogs.css']) await page.evaluate(css => {
                const style = document.createElement('style');
                style.textContent = css;
                document.head.appendChild(style);
            }, fs.readFileSync(file, 'utf8'));
            for (const file of ['public/vendor/jquery/jquery.min.js', 'public/vendor/bootstrap/js/bootstrap.bundle.min.js', 'public/js/timetable-review.js']) await page.addScriptTag({ content: fs.readFileSync(file, 'utf8') });
            await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
        };
        await load(false);
        const trigger = page.locator('.tt-start-choice');
        await trigger.click();
        await page.locator('#tt-create-modal.show').waitFor();
        await page.waitForFunction(() => document.activeElement.id === 'tt-create-modal');
        assert.equal(await page.locator('.tt-start-option:visible').count(), 0);
        assert.equal(await page.locator('#tt-create-modal').getAttribute('aria-modal'), 'true');
        await page.keyboard.press('Escape');
        await page.locator('#tt-create-modal').waitFor({ state: 'hidden' });
        await page.waitForFunction(() => document.activeElement.matches('.tt-start-choice'));
        await trigger.click();
        await page.waitForFunction(() => document.activeElement.id === 'tt-create-modal');
        await page.getByRole('button', { name: 'Cancel', exact: true }).click();
        await page.locator('#tt-create-modal').waitFor({ state: 'hidden' });
        await load(true);
        await page.locator('#tt-create-modal.show').waitFor();
        fs.mkdirSync('storage/framework/testing/timetables-layout', { recursive: true });
        for (const width of [375, 768, 1440]) for (const theme of ['light', 'dark']) {
            await page.setViewportSize({ width, height: 800 });
            await page.evaluate(value => document.body.classList.toggle('dtc-dark', value === 'dark'), theme);
            assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
            const columns = await page.locator('.tt-create-modal .tt-grid').evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length);
            assert.equal(columns, width < 576 ? 1 : 2);
            await page.getByRole('button', { name: 'Create draft', exact: true }).scrollIntoViewIfNeeded();
            await page.getByRole('button', { name: 'Create draft', exact: true }).click({ trial: true });
            await page.screenshot({ path: `storage/framework/testing/timetables-layout/create-${width}-${theme}.png` });
        }
        console.log('PASS: creation modal opens, cancels, restores focus, reopens and fits responsive layouts (fixture)');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
