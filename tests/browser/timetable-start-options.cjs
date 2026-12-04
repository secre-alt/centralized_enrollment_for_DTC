const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('assert');

(async () => {
    fs.mkdirSync('storage/framework/testing/timetables-layout', { recursive: true });
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 375, height: 800 } });
        await page.setContent('<div class="tt-workspace"><section class="card tt-card"><div class="card-body"><p class="tt-help tt-start-term">Current term</p><div class="tt-start-options">' + ['manual', 'demo', 'copy', 'import'].map(intent => `<details class="tt-start-option" ${intent === 'import' ? 'open' : ''}><summary>${intent}<span class="tt-help">Details</span></summary><form><input name="intent" value="${intent}"></form></details>`).join('') + '</div></div></section></div>');
        await page.evaluate(() => {
            document.body.classList.add('sidebar-mini', 'sidebar-collapse');
            const workspace = document.querySelector('.tt-workspace');
            const wrapper = document.createElement('div');
            wrapper.className = 'wrapper';
            wrapper.innerHTML = '<nav class="main-header navbar">DTC Enrollment Management System</nav><aside class="main-sidebar sidebar-dark-primary">Timetables</aside><div class="content-wrapper"><section class="content-header"><h1>Timetables</h1></section><section class="content"></section></div><footer class="main-footer"><div class="dtc-footer-content"><span>Danao Technological College</span><span>Centralized Enrollment Management System</span></div></footer>';
            document.body.appendChild(wrapper);
            wrapper.querySelector('.content').appendChild(workspace);
        });
        for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/dtc-dark-global.css', 'public/css/dtc-search.css', 'public/css/utilities.css', 'public/css/responsive.css', 'public/css/timetables.css', 'public/css/dtc-layout.css', 'public/css/portal-modals.css', 'public/css/confirmation-dialogs.css']) await page.evaluate(css => {
            const style = document.createElement('style'); style.textContent = css; document.head.appendChild(style);
        }, fs.readFileSync(file, 'utf8'));
        await page.addScriptTag({ content: fs.readFileSync('public/vendor/jquery/jquery.min.js', 'utf8') });
        await page.addScriptTag({ content: fs.readFileSync('public/vendor/bootstrap/js/bootstrap.bundle.min.js', 'utf8') });
        await page.addScriptTag({ content: fs.readFileSync('public/js/timetable-review.js', 'utf8') });
        await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
        const buttons = page.locator('.tt-start-choice');
        assert.equal(await buttons.count(), 4);
        assert.deepEqual(await buttons.allTextContents(), ['manualDetails', 'copyDetails', 'importDetails', 'demoDetails']);
        await page.waitForFunction(() => document.activeElement.id === 'tt-create-modal-import');
        await page.keyboard.press('Escape');
        await page.locator('#tt-create-modal-import').waitFor({ state: 'hidden' });
        assert.equal(await page.locator('.tt-start-choice-grid > button').count(), 3);
        await buttons.nth(0).click();
        await page.waitForFunction(() => document.activeElement.id === 'tt-create-modal-manual');
        assert.equal(await page.locator('#tt-create-modal-manual').getAttribute('aria-modal'), 'true');
        await page.keyboard.press('Escape');
        await page.locator('#tt-create-modal-manual').waitFor({ state: 'hidden' });
        assert.equal(await page.locator('.tt-start-option:visible').count(), 0);
        for (const width of [320, 768, 1440]) for (const theme of ['light', 'dark']) {
            await page.setViewportSize({ width, height: 800 });
            await page.evaluate(value => document.body.classList.toggle('dtc-dark', value === 'dark'), theme);
            const layout = await page.evaluate(() => {
                const term = document.querySelector('.tt-start-term').getBoundingClientRect();
                const grid = document.querySelector('.tt-start-choice-grid').getBoundingClientRect();
                return { gap: grid.top - term.bottom, overflow: document.documentElement.scrollWidth > innerWidth };
            });
            assert.equal(layout.gap, 16, `${width}/${theme}: term spacing`);
            assert.equal(layout.overflow, false, `${width}/${theme}: overflow`);
            await buttons.last().scrollIntoViewIfNeeded();
            await buttons.last().click({ trial: true });
            await page.screenshot({ path: `storage/framework/testing/timetables-layout/choices-${width}-${theme}.png` });
        }
        await page.screenshot({ path: 'storage/framework/testing/timetables-layout/start-options.png' });
        console.log('PASS: three primary choices, secondary demo and restored creation modals');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
