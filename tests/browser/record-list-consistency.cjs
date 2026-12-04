// Run render-record-lists.php first. Current Blade in an archived portal shell; no live requests.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing');
const shell = fs.readFileSync(path.join(directory, 'registrar-slots-add-errors.html'), 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
const pages = {
    'staff-documents': ['registrar-workspace.css', 'dtc-filters.css'],
    'appointment-table': ['registrar-workspace.css', 'dtc-filters.css', 'registrar-appointments-polish.css'],
    'portal-documents': ['document-request-flow.css', 'dtc-filters.css', 'alumni-request-history.css'],
    'portal-appointments': ['document-request-flow.css', 'booking-create.css', 'advising-appointments.css'],
};
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const width of [320, 768, 1440]) for (const dark of [false, true]) for (const [name, styles] of Object.entries(pages)) {
            const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                return url.hostname === 'localhost' && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()
                    ? route.fulfill({ path: asset }) : route.abort();
            });
            await page.setContent(shell, { waitUntil: 'load' });
            await page.evaluate(({ content, header, styles, dark, width }) => {
                document.querySelector('.preloader')?.remove();
                document.documentElement.classList.add('dtc-pwa-ready');
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.toggle('sidebar-collapse', width < 992);
                document.body.classList.remove('sidebar-open');
                document.querySelector('.content-header > .container-fluid').innerHTML = header;
                document.querySelector('.content > .container-fluid').innerHTML = content;
                document.querySelector('link[href*="registrar-slots.css"]')?.remove();
                // List-specific styles follow the shell; shared presentation is last in the live views.
                for (const file of [...styles, 'record-lists.css']) {
                    const link = document.createElement('link'); link.rel = 'stylesheet'; link.href = 'http://localhost/css/' + file; document.head.append(link);
                }
            }, { content: fs.readFileSync(path.join(directory, name + '-content.html'), 'utf8'), header: fs.readFileSync(path.join(directory, name + '-header.html'), 'utf8'), styles, dark, width });
            await page.addScriptTag({ path: path.join(root, 'public/vendor/lucide/lucide.min.js') });
            await page.evaluate(() => lucide.createIcons());
            await page.waitForFunction(() => getComputedStyle(document.querySelector('.dtc-record-header h1,.dtc-record-header h4')).lineHeight !== 'normal');
            await page.evaluate(() => document.fonts.ready);
            const result = await page.evaluate(() => {
                const header = document.querySelector('.dtc-record-header').getBoundingClientRect();
                const content = document.querySelector('.content > .container-fluid').getBoundingClientRect();
                const title = document.querySelector('.dtc-record-header h1,.dtc-record-header h4');
                const record = document.querySelector('.dr-req,.dtc-advising-appointment,.card');
                return { overflow: document.documentElement.scrollWidth > innerWidth + 1, font: getComputedStyle(title).fontSize,
                    aligned: Math.abs(header.left - content.left - parseFloat(getComputedStyle(document.querySelector('.content > .container-fluid')).paddingLeft)) < 2,
                    badge: !!document.querySelector('.dtc-status-badge .dtc-status-dot'),
                    recordWidth: record.getBoundingClientRect().width };
            });
            assert.ok(!result.overflow && result.aligned && result.badge, `${name}/${width}/${dark}: ${JSON.stringify(result)}`);
            assert.equal(result.font, width < 576 ? '24px' : '28px');
            if (name === 'staff-documents' || name === 'appointment-table') {
                assert.equal(await page.locator('.dtc-record-tabs > a[aria-current="page"]').evaluate(el => getComputedStyle(el).borderBottomWidth), '2px');
                assert.equal(await page.locator('.dtc-record-tabs').evaluate(el => getComputedStyle(el).display), 'flex');
                assert.equal(await page.locator('.dtc-record-tabs > a').first().evaluate(el => getComputedStyle(el).borderRadius), '0px');
                assert.ok(await page.locator('.dtc-record-results').isVisible());
            }
            if (name === 'staff-documents' && width < 1280) assert.equal(await page.locator('.dq-row').first().evaluate(el => getComputedStyle(el).display), 'grid');
            await page.evaluate(() => scrollTo(0, document.documentElement.scrollHeight));
            const lastAction = page.locator('.content .btn:visible,.content .dr-btn:visible').last();
            await lastAction.scrollIntoViewIfNeeded();
            assert.ok(await lastAction.evaluate(el => { const b = el.getBoundingClientRect(); return document.elementFromPoint(b.x + b.width / 2, b.y + b.height / 2)?.closest('button,a') === el; }), 'Final action clears the fixed footer');
            await page.evaluate(() => scrollTo(0, 0));
            await page.screenshot({ path: path.join(directory, `record-list-${name}-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
            await page.close();
        }
        console.log('PASS: four current list views in the portal shell, three widths, both themes, shared headings/tabs/badges, overflow and footer clearance.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
