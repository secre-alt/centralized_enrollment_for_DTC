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
        for (const width of [320, 390, 768, 1024, 1280, 1440]) for (const dark of [false, true]) {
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
            await page.addScriptTag({ path: path.join(root, 'public/vendor/lucide/lucide.min.js') });
            await page.addScriptTag({ path: path.join(root, 'public/vendor/jquery/jquery.min.js') });
            await page.addScriptTag({ path: path.join(root, 'public/vendor/bootstrap/js/bootstrap.bundle.min.js') });
            await page.evaluate(() => lucide.createIcons());
            await page.waitForFunction(() => getComputedStyle(document.querySelector('.rg-booking-actions')).gap === '8px');
            await page.evaluate(() => document.fonts.ready);
            assert.equal(await page.locator('#registrar-table-2 th[scope="col"]').count(), 6);
            assert.equal(await page.locator('.rg-booking-details').count(), 6);
            assert.equal(await page.locator('#registrar-table-2 tbody tr').last().locator('.rg-booking-confirm').count(), 0, 'Expired pending requests cannot be confirmed from the queue');
            assert.equal(await page.locator('#registrar-table-2 tbody tr').last().locator('.rg-booking-actions').innerText().then(text => text.includes('Time passed')), true);
            assert.ok((await page.locator('#appointmentDetailsModal6').textContent()).includes('This request can no longer be confirmed'));
            assert.equal(await page.locator('#registrar-table-2 tbody tr').nth(3).locator('.rg-booking-confirm').count(), 1, 'Future pending requests can still be confirmed');
            assert.equal(await page.locator('.rg-appointment-purpose').first().innerText(), 'Not provided');
            assert.equal(await page.locator('.rg-appointment-student-role').count(), 0);
            const preview = page.locator('.rg-appointment-purpose-preview').nth(3);
            const fullPurpose = await preview.textContent();
            assert.equal(await page.locator('#appointmentDetailsModal4 .rg-appointment-details-list').textContent().then(text => text.includes(fullPurpose)), true, 'Full purpose remains available in Details');
            assert.equal(await preview.evaluate(element => element.getBoundingClientRect().height <= parseFloat(getComputedStyle(element).lineHeight) * 2 + 1), true, 'Purpose preview uses at most two lines');
            assert.equal(await page.locator('#appointmentDetailsModal4 .rg-appointment-details-list').textContent().then(text => text.includes('long.email.long.email.')), true, 'Full email remains available in Details');
            if (width >= 1280) {
                const rows = await page.locator('#registrar-table-2 tbody tr').evaluateAll(rows => rows.map(row => {
                    const buttons = [...row.querySelectorAll('.rg-booking-actions .btn')].map(button => button.getBoundingClientRect());
                    return { height: row.getBoundingClientRect().height, centers: buttons.map(box => box.y + box.height / 2) };
                }));
                assert.ok(rows[0].height < 90, 'Single-action rows do not reserve space for a second action');
                assert.ok(rows.every(row => row.centers.every(y => Math.abs(y - row.centers[0]) < 2)), 'Desktop actions share one horizontal line');
                assert.equal(await page.locator('.rg-booking-actions').first().evaluate(group => getComputedStyle(group).minHeight), '0px');
            } else {
                assert.ok(await page.locator('td[data-reg-label="Purpose"]').evaluateAll(cells => cells.every(cell => getComputedStyle(cell).padding === '0px')), 'Cards do not inherit desktop cell padding');
                const cards = await page.locator('#registrar-table-2 tbody tr').evaluateAll(rows => rows.map(row => {
                    const date = row.querySelector('[data-reg-label="Date & Time"]').getBoundingClientRect();
                    const status = row.querySelector('[data-reg-label="Status"]').getBoundingClientRect();
                    const actions = row.querySelector('[data-reg-label="Actions"]').getBoundingClientRect();
                    return { inside: actions.left >= 0 && actions.right <= innerWidth && status.right <= innerWidth,
                        centers: Math.abs(date.y + date.height / 2 - status.y - status.height / 2),
                        display: getComputedStyle(row).display };
                }));
                assert.ok(cards.every(card => card.inside && card.centers < 2 && card.display === 'grid'), 'Cards keep date/status together and actions within the viewport');
                assert.ok(await page.locator('.rg-appointment-queue .table-responsive').evaluate(element => element.scrollWidth <= element.clientWidth + 1), 'No sideways scrolling to reach card actions');
            }
            assert.equal(await page.locator('.rg-booking-next:not(.btn-primary)').count(), 0, 'Workflow actions use one shared button style');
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
            if (width >= 1280) assert.ok(layout.cells.every(cell => cell.align === 'middle'), 'Desktop/tablet cells are vertically centered');
            const details = page.locator('.rg-booking-details').last();
            await details.scrollIntoViewIfNeeded();
            await page.evaluate(() => window.scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' }));
            assert.ok(await details.evaluate(button => {
                const box = button.getBoundingClientRect();
                return document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2)?.closest('button') === button;
            }), `Final action clears the footer and remains clickable at ${width}/${dark}`);
            await details.click();
            await page.waitForFunction(() => document.getElementById('appointmentDetailsModal6').classList.contains('show'));
            const modal = page.locator('#appointmentDetailsModal6 .modal-dialog');
            const modalBox = await modal.boundingBox();
            assert.ok(modalBox.x >= 0 && modalBox.x + modalBox.width <= width + 1, 'Details dialog fits the viewport');
            await page.locator('#appointmentDetailsModal6 .modal-footer button').click();
            await page.waitForFunction(() => document.getElementById('appointmentDetailsModal6').getAttribute('aria-hidden') === 'true');
            await page.waitForFunction(() => document.activeElement?.matches('.rg-booking-details'));
            await page.mouse.move(0, 0);
            await page.evaluate(() => {
                document.activeElement.blur();
                window.scrollTo({ top: 0, behavior: 'instant' });
                document.querySelector('.rg-appointment-queue .table-responsive').scrollLeft = 0;
            });
            await page.screenshot({ path: path.join(directory, `appointment-table-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
            await page.close();
        }
        console.log('PASS: current Blade table in portal shell, six widths, two themes, long text, column alignment, action order, overflow and footer clearance.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
