const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('assert');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const page = await browser.newPage();
        await page.setContent('<div class="tt-workspace"><button data-toggle="modal" data-target="#test">Edit</button><div class="modal" id="test" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header">Edit subject</div><div class="modal-body"><form><label for="instructor">Instructor</label><select id="instructor" data-timetable-picker name="instructor" class="form-control"><option value="">Choose instructor</option>' + Array.from({ length: 80 }, (_, i) => `<option value="${i}">Fictional instructor ${i}</option>`).join('') + '</select><button type="submit">Save</button></form></div></div></div></div></div>');
        for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/dtc-dark-global.css', 'public/css/timetables.css', 'public/css/portal-modals.css']) await page.evaluate(css => {
            const style = document.createElement('style'); style.textContent = css; document.head.appendChild(style);
        }, fs.readFileSync(file, 'utf8'));
        for (const file of ['public/vendor/jquery/jquery.min.js', 'public/vendor/bootstrap/js/bootstrap.bundle.min.js', 'public/js/timetable-picker.js']) {
            if (fs.existsSync(file)) await page.addScriptTag({ content: fs.readFileSync(file, 'utf8') });
        }
        await page.getByRole('button', { name: 'Edit', exact: true }).click();
        const input = page.getByRole('combobox');
        assert.equal(await input.count(), 1, 'Long native select must be enhanced');
        fs.mkdirSync('storage/framework/testing/timetables-layout', { recursive: true });
        for (const width of [375, 768, 1440]) for (const theme of ['light', 'dark']) {
            await page.setViewportSize({ width, height: 650 });
            await page.evaluate(theme => document.body.classList.toggle('dtc-dark', theme === 'dark'), theme);
            await input.click();
            const box = await page.getByRole('listbox').boundingBox();
            assert(box.height <= 241 && box.height > 0);
            assert(box.x >= 0 && box.x + box.width <= width + 1);
            assert(box.y >= 0 && box.y + box.height <= 651);
            await page.getByRole('option').last().scrollIntoViewIfNeeded();
            await page.getByRole('option').last().click();
            assert.equal(await page.locator('select').inputValue(), '79');
            await input.click();
            await page.screenshot({ path: `storage/framework/testing/timetables-layout/dropdown-${width}-${theme}.png` });
            await input.fill('instructor 79');
            assert.equal(await page.getByRole('option').count(), 1);
            await input.press('ArrowDown');
            await input.press('Enter');
            assert.equal(await page.locator('select').inputValue(), '79');
            assert.equal(await page.locator('form').evaluate(form => new FormData(form).get('instructor')), '79');
            await input.click();
            await input.press('Escape');
            assert.equal(await input.getAttribute('aria-expanded'), 'false');
            assert.equal(await page.locator('#test').isVisible(), true);
            await input.fill('No such instructor');
            assert((await page.getByRole('listbox').textContent()).includes('No matches'));
            await input.press('Tab');
            assert.equal(await page.locator('select').inputValue(), '79');
        }
        await page.evaluate(() => { document.querySelector('select').selectedOptions[0].textContent = 'Updated room availability'; });
        await page.waitForFunction(() => document.querySelector('[role="combobox"]').value === 'Updated room availability');
        console.log('PASS: bounded searchable picker, keyboard selection, Escape, submitted value and dynamic labels (fixture)');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
