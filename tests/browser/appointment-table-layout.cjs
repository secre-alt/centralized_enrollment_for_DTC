// Run php tests/browser/render-appointment-table.php first. Current Blade in an archived portal shell; no live requests.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing');
const shell = fs.readFileSync(path.join(directory, 'registrar-slots-add-errors.html'), 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
const content = fs.readFileSync(path.join(directory, 'appointment-table-content.html'), 'utf8');
const header = fs.readFileSync(path.join(directory, 'appointment-table-header.html'), 'utf8');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const width of [390, 768, 1440]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) {
                    return route.fulfill({ path: asset });
                }
                return route.abort();
            });
            await page.setContent(shell, { waitUntil: 'domcontentloaded' });
            await page.evaluate(({ content, header, dark, width }) => {
                document.querySelectorAll('.preloader').forEach(node => node.remove());
                document.documentElement.classList.add('dtc-pwa-ready');
                document.querySelector('.content-header > .container-fluid').innerHTML = header;
                document.querySelector('.content > .container-fluid').innerHTML = content;
                document.querySelector('link[href*="registrar-slots.css"]').href = 'http://localhost/css/registrar-appointments-polish.css';
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.remove('sidebar-open');
                document.body.classList.toggle('sidebar-collapse', width < 992);
            }, { content, header, dark, width });
            await page.waitForFunction(() => getComputedStyle(document.querySelector('.rg-booking-actions')).gap === '8px');
            await page.evaluate(() => document.fonts.ready);
            assert.equal(await page.locator('#registrar-table-2 th[scope="col"]').count(), 6);
            assert.equal(await page.locator('.rg-booking-details').count(), 5);
            assert.equal(await page.locator('.rg-appointment-purpose').first().innerText(), 'Not provided');
            assert.equal(await page.locator('.rg-appointment-student-role').count(), 0);
            const preview = page.locator('.rg-appointment-purpose-preview').nth(3);
            const fullPurpose = await preview.textContent();
            assert.equal(await page.locator('#appointmentDetailsModal4 .rg-appointment-details-list').textContent().then(text => text.includes(fullPurpose)), true, 'Full purpose remains available in Details');
            assert.equal(await preview.evaluate(element => element.getBoundingClientRect().height <= parseFloat(getComputedStyle(element).lineHeight) * 2 + 1), true, 'Purpose preview uses at most two lines');
            assert.equal(await page.locator('#appointmentDetailsModal4 .rg-appointment-details-list').textContent().then(text => text.includes('long.email.long.email.')), true, 'Full email remains available in Details');
            if (width >= 768) {
                const rows = await page.locator('#registrar-table-2 tbody tr').evaluateAll(rows => rows.map(row => ({
                    height: row.getBoundingClientRect().height,
                    buttons: [...row.querySelectorAll('.rg-booking-actions .btn')].map(button => button.getBoundingClientRect().width),
                    detailsTop: row.querySelector('.rg-booking-details').getBoundingClientRect().top - row.getBoundingClientRect().top,
                })));
                assert.ok(Math.max(...rows.map(row => row.height)) - Math.min(...rows.map(row => row.height)) < 2, 'Long purpose and email do not stretch desktop rows');
                assert.ok(rows.every(row => row.buttons.every(width => Math.abs(width - row.buttons[0]) < 2)), 'Row action buttons have equal widths');
                assert.ok(Math.max(...rows.map(row => row.detailsTop)) - Math.min(...rows.map(row => row.detailsTop)) < 2, 'Details aligns consistently within desktop rows');
            } else {
                assert.ok(await page.locator('td[data-reg-label="Purpose"]').evaluateAll(cells => cells.every(cell => getComputedStyle(cell).padding === '0px')), 'Mobile cards do not inherit desktop cell padding');
            }
            const contrast = await page.evaluate(() => {
                const luminance = color => color.match(/[\d.]+/g).slice(0, 3).map(Number)
                    .map(value => value / 255).map(value => value <= .04045 ? value / 12.92 : ((value + .055) / 1.055) ** 2.4)
                    .reduce((sum, value, index) => sum + value * [.2126, .7152, .0722][index], 0);
                return ['.rg-appointment-student-email', '.rg-booking-details'].map(selector => {
                    const element = document.querySelector(selector);
                    let surface = element;
                    while (getComputedStyle(surface).backgroundColor === 'rgba(0, 0, 0, 0)') surface = surface.parentElement;
                    const foreground = luminance(getComputedStyle(element).color);
                    const background = luminance(getComputedStyle(surface).backgroundColor);
                    return { selector, ratio: (Math.max(foreground, background) + .05) / (Math.min(foreground, background) + .05) };
                });
            });
            assert.ok(contrast.every(result => result.ratio >= 4.5), `Readable secondary text: ${JSON.stringify(contrast)}`);
            const layout = await page.evaluate(() => {
                const queue = document.querySelector('.rg-appointment-queue').getBoundingClientRect();
                const parent = document.querySelector('.content > .container-fluid').getBoundingClientRect();
                const heading = document.querySelector('.rg-appointment-page-heading').getBoundingClientRect();
                return { overflow: document.documentElement.scrollWidth > innerWidth + 1,
                    left: Math.abs(heading.left - queue.left), right: Math.abs(heading.right - queue.right),
                    parentContains: queue.left >= parent.left && queue.right <= parent.right,
                    cells: [...document.querySelectorAll('#registrar-table-2 tbody td')].map(cell => ({
                        label: cell.dataset.regLabel, width: cell.clientWidth, scroll: cell.scrollWidth, padding: getComputedStyle(cell).padding, overflow: cell.scrollWidth > cell.clientWidth + 1,
                        align: getComputedStyle(cell).verticalAlign,
                    })),
                    firstActions: [...document.querySelectorAll('.rg-booking-actions')].every(group => group.firstElementChild.classList.contains('rg-booking-details')),
                };
            });
            assert.equal(layout.overflow, false, `No page overflow at ${width}`);
            assert.ok(layout.left < 2 && layout.right < 2 && layout.parentContains, 'Heading and queue share the container');
            assert.ok(layout.firstActions, 'Details remains first in every row');
            assert.deepEqual(layout.cells.filter(cell => cell.overflow), [], `No clipped cell content at ${width}`);
            if (width >= 768) assert.ok(layout.cells.every(cell => cell.align === 'middle'), 'Desktop/tablet cells are vertically centered');
            const details = page.locator('.rg-booking-details').last();
            await details.scrollIntoViewIfNeeded();
            assert.ok(await details.evaluate(button => {
                const box = button.getBoundingClientRect();
                return document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2)?.closest('button') === button;
            }), 'Final action clears the footer and remains clickable');
            await page.evaluate(() => {
                window.scrollTo(0, 0);
                document.querySelector('.rg-appointment-queue .table-responsive').scrollLeft = 0;
            });
            await page.screenshot({ path: path.join(directory, `appointment-table-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
            await page.close();
        }
        console.log('PASS: current Blade table in portal shell, three widths, two themes, long text, column alignment, action order, overflow and footer clearance.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
