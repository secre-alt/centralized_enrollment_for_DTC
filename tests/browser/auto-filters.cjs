// Current Blade filter forms in an archived full shell; no authenticated requests or database writes.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing');
const forms = JSON.parse(fs.readFileSync(path.join(directory, 'auto-filter-forms.json'), 'utf8'));
assert.equal(Object.keys(forms).length, 14);
const shell = fs.readFileSync(path.join(directory, 'registrar-slots-add-errors.html'), 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    let dropdowns = 0;
    try {
        for (const width of [320, 768, 1440]) for (const dark of [false, true]) for (const [name, markup] of Object.entries(forms)) {
            const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
            const errors = [];
            page.on('pageerror', error => errors.push(error.message));
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const file = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                return url.hostname === 'localhost' && file.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(file) && fs.statSync(file).isFile()
                    ? route.fulfill({ path: file }) : route.abort();
            });
            await page.setContent(shell, { waitUntil: 'load' });
            await page.evaluate(({ markup, width, dark }) => {
                document.querySelector('.preloader')?.remove();
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.toggle('sidebar-collapse', width < 992);
                document.body.classList.remove('sidebar-open');
                document.querySelector('.content-header > .container-fluid').innerHTML = '<div class="dtc-page-header"><h1>Filter verification</h1></div>';
                document.querySelector('.content > .container-fluid').innerHTML = markup;
                document.querySelectorAll('.collapse').forEach(panel => panel.classList.add('show'));
                for (const file of ['dtc-filters.css', 'payment-history.css', 'registrar-appointments-polish.css']) {
                    const link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'http://localhost/css/' + file; document.head.append(link);
                }
                // Real row-limit initialization requires its target table.
                document.querySelectorAll('[data-table-rows-control]').forEach(control => {
                    const table = document.createElement('table'); table.id = control.dataset.tableTarget;
                    document.querySelector('.content > .container-fluid').append(table);
                });
            }, { markup, width, dark });
            await page.addScriptTag({ path: path.join(root, 'public/js/table-rows.js') });
            await page.addScriptTag({ path: path.join(root, 'public/js/dtc-filters.js') });
            await page.evaluate(() => {
                document.dispatchEvent(new Event('DOMContentLoaded'));
                window.submissions = [];
                document.addEventListener('submit', event => {
                    if (!event.defaultPrevented) submissions.push(Object.fromEntries(new FormData(event.target)));
                    event.preventDefault();
                });
            });
            const form = page.locator('.content form').first();
            const live = await form.evaluate(el => el.hasAttribute('data-dtc-filter-live'));
            await expect(page.locator('[data-dtc-filter-submit]:visible')).toHaveCount(0);
            if (width === 1440 && !dark) {
                if (live) {
                    // Run the actual existing AJAX block against a controlled XHR transport.
                    const view = name.startsWith('users') ? 'admin/users/index' : 'registrar/applications/index';
                    const source = fs.readFileSync(path.join(root, `resources/views/${view}.blade.php`), 'utf8');
                    const block = source.match(/\(function \(\) \{\s*var searchInput[\s\S]*?\n\}\)\(\);/)[0].replace(/\{\{ route\("[^"]+"\) \}\}/, 'http://localhost/list');
                    await page.evaluate(name => {
                        const prefix = name.startsWith('users') ? 'users' : 'applications';
                        const wrapper = document.createElement('div'); wrapper.id = prefix + '-table-wrapper'; document.body.append(wrapper);
                        window.requests = [];
                        window.XMLHttpRequest = class {
                            open(method, url) { this.url = url; }
                            setRequestHeader() {}
                            send() { requests.push(this.url); this.status = 200; this.responseText = ''; this.onload(); }
                            abort() { this.onabort?.(); }
                        };
                    }, name);
                    await page.addScriptTag({ content: block });
                    for (const select of await form.locator('select:not([data-table-rows-select])').all()) {
                        await select.selectOption({ index: 1 });
                        const count = await page.evaluate(() => requests.length);
                        await page.waitForTimeout(400);
                        assert.equal(await page.evaluate(() => requests.length), count, 'No second AJAX request');
                        assert.equal(await page.evaluate(() => submissions.length), 0, 'AJAX change does not navigate');
                        dropdowns++;
                    }
                } else {
                    for (const select of await page.locator('select').all()) {
                        await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
                        const count = await page.evaluate(() => submissions.length);
                        await select.selectOption({ index: 1 });
                        await expect.poll(() => page.evaluate(() => submissions.length)).toBe(count + 1);
                        const field = await select.getAttribute('name');
                        assert.equal(await page.evaluate(field => submissions.at(-1)[field], field), await select.inputValue(), `${name}/${field} submitted`);
                        await page.evaluate(() => document.querySelector('.content form').requestSubmit());
                        assert.equal(await page.evaluate(() => submissions.length), count + 1, 'Duplicate submission blocked');
                        dropdowns++;
                    }
                }
            }
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${name}/${width}/${dark}: no page overflow`);
            if (name === 'documents-0') {
                await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
                await page.evaluate(() => {
                    document.querySelector('#document-pickup-from').value = '2026-12-10';
                    const to = document.querySelector('#document-pickup-to'); to.value = '2026-12-01'; to.dispatchEvent(new Event('change', { bubbles: true }));
                });
                const count = await page.evaluate(() => submissions.length);
                await page.waitForTimeout(400);
                assert.equal(await page.evaluate(() => submissions.length), count, 'Reversed dates wait');
                await page.evaluate(() => {
                    for (const [id, value] of [['document-pickup-to', '2026-12-15'], ['document-type-filter', 'tor'], ['document-payment-filter', 'verified']]) {
                        const field = document.getElementById(id); field.value = value; field.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
                await expect.poll(() => page.evaluate(() => submissions.length)).toBe(count + 1);
                assert.equal(await page.evaluate(() => submissions.at(-1).pickup_to), '2026-12-15');
                await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
                await expect(form).toHaveAttribute('aria-busy', 'false');
                await expect(page.locator('#document-type-filter')).toHaveValue('');
            }
            if (name === 'appointments-0') {
                await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
                await page.locator('#appointment-sort').scrollIntoViewIfNeeded();
                assert.ok(await page.locator('#appointment-sort').evaluate(el => el.getBoundingClientRect().bottom <= document.querySelector('.main-footer').getBoundingClientRect().top), 'Sort clears fixed footer');
                await page.screenshot({ path: path.join(directory, `auto-filters-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
            }
            assert.deepEqual(errors, [], `${name}: no JavaScript errors`);
            await page.close();
        }
        const relocated = await browser.newPage();
        await relocated.setContent('<form method="GET" class="dtc-fl"><input name="search" value="Alex"><input type="hidden" name="page" value="3"><input type="hidden" name="subjects_page" value="4"><input type="hidden" name="per_page" value="25"><select name="method"><option value="gcash">GCash</option></select><select name="action"><option value="verified">Verified</option></select><div class="dtc-fl-panel"></div></form><div data-table-rows-control data-server="true" data-table-target="rows"><label data-table-rows-field>Rows<select data-table-rows-select><option value="10">10</option><option value="50">50</option></select></label></div><table id="rows"></table><form method="POST" class="dtc-fl"><select name="status"><option>A</option><option>B</option></select></form>');
        await relocated.addScriptTag({ path: path.join(root, 'public/js/table-rows.js') });
        await relocated.addScriptTag({ path: path.join(root, 'public/js/dtc-filters.js') });
        await relocated.evaluate(() => {
            document.dispatchEvent(new Event('DOMContentLoaded'));
            window.submissions = [];
            document.addEventListener('submit', event => { if (!event.defaultPrevented) submissions.push(Object.fromEntries(new FormData(event.target))); event.preventDefault(); });
        });
        await expect(relocated.locator('form[method="GET"] [data-table-rows-select]')).toHaveCount(1);
        await relocated.locator('[data-table-rows-select]').selectOption('50');
        await expect.poll(() => relocated.evaluate(() => submissions.length)).toBe(1);
        assert.deepEqual(await relocated.evaluate(() => submissions[0]), { search: 'Alex', method: 'gcash', action: 'verified', per_page: '50' });
        await relocated.locator('form[method="POST"] select').selectOption({ index: 1 });
        await relocated.waitForTimeout(400);
        assert.equal(await relocated.evaluate(() => submissions.length), 1, 'Edit forms never auto-submit');
        await relocated.close();
        const fallback = await browser.newPage({ javaScriptEnabled: false });
        for (const [name, markup] of Object.entries(forms)) {
            await fallback.setContent(markup);
            await expect(fallback.getByRole('button', { name: 'Apply', exact: true })).toBeVisible();
        }
        await fallback.close();
        console.log(`PASS: 84 full-shell form fixtures; ${dropdowns} dropdowns, AJAX isolation, custom dates, rapid changes, duplicate prevention, page restoration, responsive layouts and 14 no-JavaScript fallbacks.`);
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
