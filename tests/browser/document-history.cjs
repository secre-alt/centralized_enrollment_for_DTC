// Uses owner-scoped fixtures rendered by DocumentRequestUiTest; no server access.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');
const css = ['dtc-theme.css', 'document-request-flow.css', 'dtc-filters.css', 'alumni-request-history.css', 'dtc-layout.css']
    .map(file => fs.readFileSync(path.join(root, 'public/css', file), 'utf8')).join('\n');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const role of ['student', 'alumni']) {
            const source = fs.readFileSync(path.join(testing, `document-history-${role}.html`), 'utf8');
            const content = source.match(/<div class="dr dr-index[\s\S]*?(?=<div class="modal)/)?.[0];
            assert.ok(content, 'Run DocumentRequestUiTest to render history fixtures.');
            for (const width of [320, 390, 1280]) {
                for (const dark of [false, true]) {
                    const page = await browser.newPage({ viewport: { width, height: 900 } });
                    await page.route('**/*', route => route.abort());
                    await page.setContent('<!doctype html><meta charset="utf-8"><style>body{margin:0;padding:16px}*{box-sizing:border-box}.collapse:not(.show){display:none}</style><style>' + css + '</style><body class="' + (dark ? 'dtc-dark' : '') + '">' + content + '</body>');
                    await page.addScriptTag({ path: path.join(root, 'public/js/dtc-filters.js') });
                    await page.addScriptTag({ path: path.join(root, 'public/js/document-request.js') });
                    assert.equal(await page.locator('.dr-req-top > .dtc-status-badge:visible').count(), 6);
                    assert.equal(await page.locator('.dr-document-track li:visible').count(), 30);
                    assert.equal(await page.locator('.dr-request-grid').first().evaluate(el => getComputedStyle(el).gridTemplateColumns.split(' ').length), width < 768 ? 1 : 2);
                    assert.equal(await page.locator('.dr-document-track time').count() > 0, true);
                    const milestone = page.locator('.dr-document-track .is-done').first();
                    assert.equal(await milestone.evaluate(el => {
                        const probe = document.createElement('span'); probe.style.color = 'var(--dtc-primary)'; el.after(probe);
                        const primary = getComputedStyle(probe).color; probe.remove();
                        return getComputedStyle(el, '::before').backgroundColor === primary;
                    }), true, 'Completed milestones use the system primary color');
                    assert.equal(await milestone.evaluate(el => getComputedStyle(el, '::before').height), '14px', 'Timeline keeps circular markers on mobile');
                    const actions = await page.locator('.dr-request-actions').first().locator('.dr-btn').evaluateAll(buttons => buttons.map(button => {
                        const box = button.getBoundingClientRect();
                        return { width: box.width, height: box.height };
                    }));
                    assert.equal(actions.length, 2);
                    assert.ok(actions.every(box => Math.abs(box.width - actions[0].width) < 1 && box.height >= 44), 'Request actions have equal widths and accessible heights');
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'History must fit the viewport');
                    await page.locator('[data-filter="ready"]').click();
                    await expect(page.locator('.dr-req:visible')).toHaveCount(4);
                    await page.locator('[data-filter="cancelled"]').click();
                    await expect(page.locator('.dr-req:visible')).toHaveCount(0);
                    assert.ok(await page.locator('#drFilterEmpty').isVisible());
                    await page.locator('[data-filter="all"]').click();
                    await expect(page.locator('.dr-req:visible')).toHaveCount(6);
                    await page.screenshot({ path: path.join(testing, `document-history-${role}-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
                    await page.locator('.dr-req').first().screenshot({ path: path.join(testing, `document-timeline-${role}-${width}-${dark ? 'dark' : 'light'}.png`) });
                    await page.evaluate(source => {
                        const doc = new DOMParser().parseFromString(source, 'text/html');
                        document.body.append(doc.querySelector('#registrarContactModal'));
                    }, source);
                    for (const file of ['public/vendor/jquery/jquery.min.js', 'public/vendor/bootstrap/js/bootstrap.bundle.min.js']) {
                        await page.addScriptTag({ path: path.join(root, file) });
                    }
                    const app = fs.readFileSync(path.join(root, 'public/js/dtc-app.js'), 'utf8');
                    await page.addScriptTag({ content: app.slice(0, app.indexOf('const DTC_THEME_KEY')) });
                    await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
                    const contact = page.locator('[data-document-reference]').first();
                    const requestId = await contact.getAttribute('data-document-reference');
                    await contact.click();
                    assert.equal(await page.locator('[data-contact-reference]').textContent(), 'Document request D-' + requestId);
                    assert.equal(await page.locator('[data-contact-copy]').getAttribute('data-copy-value'), 'Document request D-' + requestId);
                    await page.close();
                }
            }
            const appointmentSource = fs.readFileSync(path.join(testing, `document-appointment-history-${role}.html`), 'utf8');
            for (const width of [320, 390, 1280]) {
                for (const dark of [false, true]) {
                    const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
                    await page.route('**/*', route => route.abort());
                    const markup = await page.evaluate(source => {
                        const doc = new DOMParser().parseFromString(source, 'text/html');
                        return doc.querySelector('.dtc-page-header').outerHTML + doc.querySelector('.dr-appointment-history').outerHTML;
                    }, appointmentSource);
                    await page.setContent(`<!doctype html><meta charset="utf-8"><style>body{margin:0;padding:16px}*{box-sizing:border-box}</style><style>${css}</style><body class="${dark ? 'dtc-dark' : ''}"><main class="content-wrapper">${markup}</main></body>`);
                    assert.equal(await page.locator('.dr-history-intro').count(), 0, 'Empty history should explain pickup once');
                    assert.equal(await page.locator('.dr-history-empty-actions a:visible').count(), 2);
                    const card = await page.locator('.dr-visit-empty').boundingBox();
                    const copy = await page.locator('.dr-history-empty-copy p').boundingBox();
                    const action = await page.locator('.dr-history-empty-actions').boundingBox();
                    assert.ok(card.height < (width < 576 ? 480 : 260), 'Empty state should remain compact');
                    assert.ok(action.y >= copy.y + copy.height + 16, 'Actions need space after guidance');
                    assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), 'Appointment history must fit the viewport');
                    await page.screenshot({ path: path.join(testing, `document-appointment-history-${role}-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true, animations: 'disabled' });
                    await page.close();
                }
            }
        }
        console.log('Passed: document history filters and appointment empty-state spacing, both roles, desktop/mobile, light/dark (24 cases).');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
