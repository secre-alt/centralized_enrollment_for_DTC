// Real Admin/Registrar Blade fixtures from PromotionReviewFlowTest. No live writes.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');
const read = file => fs.readFileSync(path.join(testing, file + '.html'), 'utf8');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const role of ['registrar', 'admin']) for (const width of [320, 768, 1280, 1600]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 836 } });
            const markup = await page.evaluate(source => {
                const doc = new DOMParser().parseFromString(source, 'text/html');
                doc.querySelectorAll('script').forEach(el => el.remove());
                doc.querySelector('.preloader')?.remove();
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, read('promotion-review-' + role));
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                if (route.request().resourceType() === 'document') return route.fulfill({ contentType: 'text/html', body: markup });
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet' && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) return route.fulfill({ path: asset, contentType: 'text/css' });
                return route.abort();
            });
            await page.goto('http://localhost/registrar/enrollments/1?promotion=1');
            await page.evaluate(dark => document.body.classList.toggle('dtc-dark', dark), dark);
            await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important}' });
            for (const file of ['dtc-feedback.js', 'promotion-review.js']) await page.addScriptTag({ content: fs.readFileSync(path.join(root, 'public/js', file), 'utf8') });
            const container = await page.locator('.content > .container-fluid').boundingBox();
            const card = await page.locator('.dtc-review-standalone').boundingBox();
            assert.ok(Math.abs(container.x - card.x) < 1 && Math.abs(container.width - card.width) < 1);
            assert.equal(await page.locator('.rg-promotion-evidence').getAttribute('open'), null);
            assert.equal(await page.locator('[data-dismiss="modal"]').count(), 0);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
            const selectedSidebar = await page.locator('.main-sidebar a.active').allTextContents();
            assert.ok(selectedSidebar.some(text => text.includes('Students & Alumni')));
            assert.ok(!selectedSidebar.some(text => text.includes('Review Enrollments')));
            const back = new URL(await page.getByRole('link', { name: 'Back to candidates' }).getAttribute('href'));
            assert.equal(back.searchParams.get('page'), '2');
            assert.equal(back.searchParams.get('promotion_eligible'), '1');
            const review = page.locator('[data-promotion-confirm]');
            await review.click();
            assert.equal(await page.locator('#dtcConfirmModal').getAttribute('aria-hidden'), 'true');
            await page.locator('#promotion-graduation-year').selectOption('2026');
            await review.click();
            await page.waitForFunction(() => document.querySelector('#dtcConfirmModal').getAttribute('aria-hidden') === 'false');
            const message = await page.locator('#dtcConfirmMessage').textContent();
            assert.ok(message.includes('2026') && message.includes('alumni access'));
            assert.ok(message.includes(await page.locator('#promotion-student-name').textContent()));
            await page.locator('#dtcConfirmCancel').click();
            assert.equal(await page.locator('#promotion-graduation-year').inputValue(), '2026');
            assert.equal(await review.evaluate(el => document.activeElement === el), true);
            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            await review.scrollIntoViewIfNeeded();
            assert.ok(await review.evaluate(el => {
                const box = el.getBoundingClientRect();
                return box.bottom <= document.querySelector('.main-footer').getBoundingClientRect().top;
            }));
            await page.evaluate(() => window.scrollTo(0, 0));
            await page.screenshot({ path: path.join(testing, `promotion-review-${role}-${width}-${dark ? 'dark' : 'light'}.png`), fullPage: true });
            await page.evaluate(() => {
                window.fixtureSubmissions = 0;
                document.addEventListener('submit', event => {
                    if (!event.defaultPrevented) window.fixtureSubmissions++;
                    event.preventDefault();
                });
            });
            await review.click();
            await page.locator('#dtcConfirmOk').click();
            await page.locator('#promotion-review-form').evaluate(form => form.requestSubmit());
            assert.equal(await page.evaluate(() => window.fixtureSubmissions), 1);
            assert.equal(await review.isDisabled(), true);
            await page.evaluate(() => window.dispatchEvent(new Event('pageshow')));
            assert.equal(await review.isDisabled(), false);
            await page.close();
        }
        // Exercise real navigation and session-storage restoration with static Blade responses.
        const page = await browser.newPage({ viewport: { width: 1280, height: 400 } });
        function settled(source) { return source.replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, ''); }
        await page.route('**/*', route => {
            const url = new URL(route.request().url());
            if (route.request().resourceType() === 'document') return route.fulfill({ contentType: 'text/html', body: settled(read(url.pathname.includes('/enrollments/') ? 'promotion-review-registrar' : 'promotion-candidates-registrar')) });
            const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
            if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet' && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) return route.fulfill({ path: asset, contentType: 'text/css' });
            return route.abort();
        });
        const script = fs.readFileSync(path.join(root, 'public/js/promotion-review.js'), 'utf8');
        async function prepare() { await page.locator('.preloader').evaluate(el => el.remove()); await page.addScriptTag({ content: script }); }
        await page.goto('http://localhost/registrar/students?q=Candidate&promotion_eligible=1&per_page=5');
        await prepare();
        const link = page.locator('[data-promotion-review]').first();
        await link.scrollIntoViewIfNeeded();
        const y = await page.evaluate(() => scrollY);
        await link.click();
        await page.waitForURL('**/registrar/enrollments/**');
        await prepare();
        await page.getByRole('link', { name: 'Back to candidates' }).evaluate(el => {
            // Use this fixture's originating page filters; the review fixture also tests page=2 above.
            el.href = 'http://localhost/registrar/students?q=Candidate&promotion_eligible=1&per_page=5';
        });
        await page.getByRole('link', { name: 'Back to candidates' }).click();
        await page.waitForURL('**/registrar/students?**');
        await prepare();
        await page.waitForFunction(y => Math.abs(scrollY - y) <= 1, y);
        assert.equal(await page.locator('[data-promotion-review]').first().evaluate(el => document.activeElement === el), true);
        await page.close();
        console.log('PASS: 16 role/viewport/theme promotion fixtures, native validation, year-specific confirmation, cancellation/focus, duplicate prevention, footer clearance and list-position restoration.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
