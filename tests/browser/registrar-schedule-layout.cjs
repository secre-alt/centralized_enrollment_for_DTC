// Uses the real page rendered by AppointmentSchedulingTest; submits no forms.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing');
const source = fs.readFileSync(path.join(directory, 'registrar-office-schedule.html'), 'utf8');
const css = ['vendor/adminlte/dist/css/adminlte.min.css', 'css/dtc-theme.css', 'css/registrar-workspace.css', 'css/registrar-appointments-polish.css', 'css/dtc-layout.css']
    .map(file => fs.readFileSync(path.join(root, 'public', file), 'utf8')).join('\n');

(async () => {
    const browser = await chromium.launch(process.env.EDGE_BINARY
        ? { executablePath: process.env.EDGE_BINARY, headless: true }
        : { channel: 'msedge', headless: true });
    try {
        for (const width of [320, 390, 1280]) {
            for (const dark of [false, true]) {
                const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
                const errors = [];
                page.on('pageerror', error => errors.push(error.message));
                await page.route('**/*', route => route.abort());
                const markup = await page.evaluate(source => {
                    const doc = new DOMParser().parseFromString(source, 'text/html');
                    return doc.querySelector('.rg-appointment-schedule').outerHTML;
                }, source);
                await page.setContent(`<!doctype html><meta charset="utf-8"><style>${css}</style><body class="${dark ? 'dtc-dark' : ''}"><main class="content-wrapper"><section class="content"><div class="container-fluid">${markup}</div></section></main></body>`);
                await page.evaluate(() => {
                    window.dtcFetch = async () => ({ ok: true, json: async () => ({ affected_appointments: 2, impact_token: 'fixture-token' }) });
                });
                await page.addScriptTag({ path: path.join(root, 'public/js/registrar-office-schedule.js') });
                const rowOptions = page.locator('.rg-closure-calendar [data-table-rows-options]');
                const rowSelect = rowOptions.locator('[data-table-rows-select]');
                const calendarHeader = page.locator('.rg-closure-calendar-header');
                assert.equal(await calendarHeader.locator('[data-table-rows-options]').count(), 1);
                if (width >= 576) {
                    const [title, filters] = await Promise.all([
                        calendarHeader.locator('strong').boundingBox(),
                        rowOptions.locator('summary').boundingBox(),
                    ]);
                    assert.ok(Math.abs(title.y - filters.y) < 8, 'Calendar title and filters align in the header');
                }
                await expect(rowSelect).toBeHidden();
                await rowOptions.locator('summary').click();
                await expect(rowSelect).toBeVisible();
                await expect(rowSelect).toHaveValue('15');
                assert.deepEqual(await rowSelect.locator('option').evaluateAll(options => options.map(option => option.value)), ['5', '10', '15', '20', '25', '50']);
                await rowOptions.locator('summary').click();
                await expect(rowSelect).toBeHidden();
                assert.equal(await page.locator('fieldset.rg-schedule-section').count(), 6);
                assert.equal(await page.locator('[name="weekdays[]"]:checked').count(), 5);
                await expect(page.locator('[name="opens_at"]')).toHaveValue('08:00');
                await expect(page.locator('[name="closes_at"]')).toHaveValue('10:00');
                assert.equal(await page.locator('button[form="generate-slots"]').evaluate(button => button.form.id), 'generate-slots');
                assert.equal(await page.locator('button[form="generate-slots"]').evaluate(button => getComputedStyle(button).borderTopStyle), 'solid');
                if (width >= 576) {
                    const settings = await Promise.all(['duration', 'capacity', 'window'].map(name => page.locator(`[name="${name}"]`).boundingBox()));
                    assert.ok(settings.every(box => Math.abs(box.y - settings[0].y) < 1), 'Slot settings align despite wrapped labels');
                }
                await expect(page.locator('#closure-submit')).toBeDisabled();
                await page.locator('[name="start_date"]').fill('2026-10-20');
                await page.locator('[name="end_date"]').fill('2026-10-20');
                await page.locator('[name="title"]').fill('Official office closure');
                await expect(page.locator('#closure-impact-count')).toContainText('2 existing booking(s) affected');
                await page.locator('#closure-confirm').check();
                await expect(page.locator('#closure-submit')).toBeDisabled();
                await page.locator('#closure-impact').check();
                await expect(page.locator('#closure-submit')).toBeEnabled();
                for (const input of await page.locator('.rg-schedule-card :is(input:not([type="hidden"]), select, textarea, button)').all()) {
                    const box = await input.boundingBox();
                    assert.ok(box.x >= 0 && box.x + box.width <= width + 1, 'Form controls fit the viewport');
                }
                const days = await page.locator('.rg-schedule-day').all();
                const boxes = await Promise.all(days.map(day => day.boundingBox()));
                assert.ok(boxes.every(box => Math.abs(box.width - boxes[0].width) < 1), 'Weekdays have equal widths');
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Page fits the viewport');
                await page.screenshot({ path: path.join(directory, `registrar-schedule-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true, animations: 'disabled' });
                await page.locator('[name="end_date"]').fill('2026-10-21');
                await expect(page.locator('#closure-submit')).toBeDisabled();
                await expect(page.locator('#closure-impact')).not.toBeChecked();
                assert.deepEqual(errors, []);
                await page.close();
            }
        }
        console.log('Passed: grouped forms, balanced weekday controls, responsive light/dark layouts, saved schedule and closure review gating (6 cases).');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
