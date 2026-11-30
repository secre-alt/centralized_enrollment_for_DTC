// Rendered dtc_testing pages; browser checks never submit to the application.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const fixtures = path.join(root, 'storage/framework/testing');
const css = ['vendor/adminlte/dist/css/adminlte.min.css', 'css/dtc-theme.css', 'css/registrar-workspace.css', 'css/registrar-slots.css', 'css/dtc-layout.css', 'css/portal-modals.css', 'css/confirmation-dialogs.css']
    .map(file => fs.readFileSync(path.join(root, 'public', file), 'utf8')).join('\n');

(async () => {
    const browser = await chromium.launch(process.env.EDGE_BINARY
        ? { executablePath: process.env.EDGE_BINARY, headless: true }
        : { channel: 'msedge', headless: true });
    try {
        for (const state of ['empty', 'populated', 'add-errors', 'edit-errors']) {
            const source = fs.readFileSync(path.join(fixtures, `registrar-slots-${state}.html`), 'utf8');
            for (const width of [320, 768, 1440]) {
                for (const dark of [false, true]) {
                    const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
                    const errors = [];
                    page.on('pageerror', error => errors.push(error.message));
                    await page.route('**/*', route => route.abort());
                    const parts = await page.evaluate(source => {
                        const doc = new DOMParser().parseFromString(source, 'text/html');
                        return {
                            markup: doc.querySelector('.dtc-page-header').outerHTML + doc.querySelector('.dtc-slots-page').outerHTML,
                            script: [...doc.scripts].find(script => script.textContent.includes('Restore the edit dialog')).textContent,
                        };
                    }, source);
                    await page.setContent(`<!doctype html><meta charset="utf-8"><style>${css}</style><style>.content-wrapper{margin:0!important;padding:16px;min-height:100vh}</style><body class="${dark ? 'dtc-dark' : ''}"><main class="content-wrapper">${parts.markup}</main></body>`);
                    await page.addScriptTag({ path: path.join(root, 'public/vendor/jquery/jquery.min.js') });
                    await page.addScriptTag({ path: path.join(root, 'public/vendor/bootstrap/js/bootstrap.bundle.min.js') });
                    await page.addScriptTag({ content: parts.script });
                    const form = page.locator('.dtc-slot-add-form');
                    await expect(form).toBeVisible();
                    assert.equal(await page.locator('#addSlotModal').count(), 0);
                    assert.equal(await form.locator('button[type="submit"]').evaluate(button => {
                        const reference = document.createElement('span');
                        reference.style.backgroundColor = 'var(--dtc-primary)';
                        button.after(reference);
                        const matches = getComputedStyle(button).backgroundColor === getComputedStyle(reference).backgroundColor;
                        reference.remove();
                        return matches;
                    }), true, 'Add uses the system primary color');
                    if (state === 'empty') await expect(page.locator('.dtc-slot-empty')).toHaveText('No slots yet.');
                    if (state === 'add-errors') {
                        await expect(page.locator('[role="alert"]:visible')).toBeVisible();
                        await expect(form.locator('[name="start_time"]')).toHaveValue('09:00');
                        await expect(form.locator('[name="max_bookings"]')).toHaveValue('0');
                    }
                    if (state === 'edit-errors') {
                        await expect(page.locator('#editSlotModal')).toBeVisible();
                        await expect(page.locator('#edit_end_time')).toHaveValue('08:00');
                        await expect(page.locator('#edit_max_bookings')).toHaveValue('4');
                        await expect(page.locator('#editSlotErrors')).toBeVisible();
                        await expect(form.locator('[name="date"]')).toHaveValue('');
                        await page.locator('#editSlotModal [data-dismiss="modal"]').first().click();
                        await expect(page.locator('#editSlotModal')).toBeHidden();
                    }
                    if (state === 'populated') {
                        assert.equal(await page.locator('.dtc-slots-table tbody tr').count(), 3);
                        assert.equal(await page.locator('.dtc-slot-table-actions [data-dtc-confirm]').count(), 5);
                        await expect(page.getByText('History retained')).toBeVisible();
                        const trigger = page.locator('.dtc-slot-edit-btn').nth(1);
                        await trigger.click();
                        await expect(page.locator('#editSlotModal')).toBeVisible();
                        assert.equal(await page.locator('#editSlotModal').evaluate(modal => {
                            const header = getComputedStyle(modal.querySelector('.dtc-slot-modal-header'));
                            const content = getComputedStyle(modal.querySelector('.modal-content'));
                            return header.backgroundColor === content.backgroundColor;
                        }), true, 'Edit Slot uses the shared neutral modal header');
                        await expect(page.locator('#edit_max_bookings')).toHaveAttribute('min', '1');
                        assert.match(await page.locator('#edit_max_hint').textContent(), /1 student already booked/);
                        assert.equal(await page.locator('#editSlotForm').getAttribute('action'), await trigger.getAttribute('data-slot-url'));
                        await page.setViewportSize({ width, height: 540 });
                        const footer = await page.locator('#editSlotModal .modal-footer').boundingBox();
                        assert.ok(footer.y >= 0 && footer.y + footer.height <= 540, 'Modal actions fit short screens');
                        const close = await page.locator('#editSlotModal [aria-label="Close"]').boundingBox();
                        assert.ok(close.width >= 40 && close.height >= 40, 'Dismiss control remains easy to reach');
                        await page.locator('#edit_max_bookings').scrollIntoViewIfNeeded();
                        await expect(page.locator('#edit_max_bookings')).toBeInViewport();
                        await page.screenshot({ path: path.join(fixtures, `registrar-slot-modal-${width}-${dark ? 'dark' : 'light'}.png`), animations: 'disabled' });
                        await page.locator('#editSlotModal [data-dismiss="modal"]').first().click();
                        await expect(page.locator('#editSlotModal')).toBeHidden();
                        await expect(trigger).toBeFocused();
                        await page.setViewportSize({ width, height: 1000 });
                    }
                    assert.equal(await form.evaluate(form => form.checkValidity()), false);
                    await form.locator('[name="date"]').fill('2026-10-23');
                    await form.locator('[name="start_time"]').fill('08:00');
                    await form.locator('[name="end_time"]').fill('09:00');
                    await form.locator('[name="max_bookings"]').fill('51');
                    assert.equal(await form.evaluate(form => form.checkValidity()), false);
                    await form.locator('[name="max_bookings"]').fill('5');
                    assert.equal(await form.evaluate(form => form.checkValidity()), true);
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Layout fits the viewport');
                    for (const button of await page.locator('.dtc-slot-table-actions button').all()) {
                        const box = await button.boundingBox();
                        assert.ok(box.x >= 0 && box.x + box.width <= width, 'Slot actions stay visible');
                    }
                    const tableWidth = (await page.locator('.dtc-slots-table').boundingBox()).width;
                    if (state === 'populated' && tableWidth >= 1050) {
                        const actions = page.locator('.dtc-slot-table-actions').first();
                        const buttons = await actions.locator('button').all();
                        const boxes = await Promise.all(buttons.map(button => button.boundingBox()));
                        assert.ok(boxes.every(box => box.width === boxes[0].width && box.y === boxes[0].y), 'Desktop actions have equal widths on one row');
                        const group = await actions.boundingBox();
                        assert.ok(Math.abs(boxes.at(-1).x + boxes.at(-1).width - group.x - group.width) < 1, 'Actions align to the table edge');
                    }
                    assert.deepEqual(errors, []);
                    if (state === 'populated') await page.screenshot({ path: path.join(fixtures, `registrar-slots-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true, animations: 'disabled' });
                    await page.close();
                }
            }
        }
        console.log('Passed: inline add, native validation, table actions, edit restoration/focus, primary colors and responsive light/dark layouts (24 cases).');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
