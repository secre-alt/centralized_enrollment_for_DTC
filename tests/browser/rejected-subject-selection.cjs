const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('@playwright/test');

const view = fs.readFileSync('resources/views/student/enrollment/rejected-subjects.blade.php', 'utf8');
const script = view.match(/<script>([\s\S]*?)<\/script>/)[1];

(async () => {
    const browser = await chromium.launch({
        executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        headless: true,
    });
    try {
        const page = await browser.newPage();
        await page.setContent(`<input type="checkbox" id="select-all-subjects">
            <span id="subject-selection-count" role="status"></span>
            <span id="subject-ready-count" role="status"></span>
            ${[1, 2, 3].map(id => `<input type="checkbox" value="${id}" data-subject-replacement-toggle ${id === 3 ? 'disabled' : ''}>
                <select data-subject-replacement-select="${id}"><option value="">Choose</option><option value="a">A</option>${id === 2 ? '<option value="b">B</option>' : ''}</select>`).join('')}
            <input type="checkbox" id="confirm-choices"><script>${script}</script>`);
        const all = page.locator('#select-all-subjects');
        const subjects = page.locator('[data-subject-replacement-toggle]');
        await subjects.nth(0).check();
        assert.equal(await page.locator('[data-subject-replacement-select="1"]').inputValue(), 'a');
        assert.equal(await all.evaluate(el => el.indeterminate), true);
        await all.check();
        assert.equal(await subjects.nth(1).isChecked(), true);
        assert.equal(await subjects.nth(2).isChecked(), false);
        assert.equal(await page.locator('[data-subject-replacement-select="2"]').inputValue(), '');
        assert.equal(await page.locator('[data-subject-replacement-select="3"]').inputValue(), '');
        assert.equal(await page.locator('#confirm-choices').isChecked(), false);
        assert.equal(await page.locator('[data-subject-replacement-select="2"]').evaluate(el => el.required && !el.disabled), true);
        await page.locator('[data-subject-replacement-select="1"]').selectOption('a');
        assert.equal(await page.locator('#subject-ready-count').textContent(), '1 of 2 replacement sections chosen');
        await page.locator('[data-subject-replacement-select="2"]').selectOption('b');
        await subjects.nth(0).uncheck();
        await all.check();
        assert.equal(await page.locator('[data-subject-replacement-select="2"]').inputValue(), 'b');
        await all.uncheck();
        assert.equal(await page.locator('[data-subject-replacement-select="1"]').inputValue(), '');
        assert.equal(await page.locator('[data-subject-replacement-select="1"]').isDisabled(), true);
        assert.equal(await page.locator('#subject-selection-count').textContent(), '0 of 2 available subjects selected');
        await page.reload();
        await page.setContent(`<input type="checkbox" id="select-all-subjects"><span id="subject-selection-count"></span><script>${script}</script>`);
        assert.equal(await all.isDisabled(), true);
        console.log('PASS: automatic sole section, multiple choices left open, preserved selection, select all, disabled subjects, required sections, clearing, consent isolation and empty state.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
