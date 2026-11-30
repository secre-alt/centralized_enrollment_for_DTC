// Real saved Blade shell, source-derived page wrappers and representative content.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const testing = path.join(root, 'storage/framework/testing');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const templates = {
    profile: read('resources/views/portal/profile/show.blade.php'),
    'edit-user': read('resources/views/admin/users/edit.blade.php'),
    enrollment: read('resources/views/student/enrollment/create.blade.php'),
};
const wrappers = {};
for (const [name, source] of Object.entries(templates)) {
    assert.ok(!source.includes('row justify-content-center'), name + ': no centered partial-width page');
    if (name === 'enrollment') {
        wrappers[name] = source.match(/<div class="dtc-enrollment-create">\s*<div[^>]+>/)[0];
    } else {
        wrappers[name] = source.match(/<div class="row">\s*<div[^>]+>/)[0];
        assert.ok(!wrappers[name].includes('max-width'), name + ': no page width cap');
        assert.ok(wrappers[name].includes('col-12'), name + ': full container column');
    }
}

(async () => {
    const shell = read('storage/framework/testing/registrar-record-filters-students.html');
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const name of Object.keys(templates)) for (const width of [320, 768, 1280]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 836 } });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                if (url.hostname === 'localhost' && route.request().resourceType() === 'stylesheet'
                    && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset)) return route.fulfill({ path: asset, contentType: 'text/css' });
                return route.abort();
            });
            const markup = await page.evaluate(({ shell, name, wrapper }) => {
                const doc = new DOMParser().parseFromString(shell, 'text/html');
                doc.querySelectorAll('script').forEach(el => el.remove());
                doc.querySelector('.preloader')?.remove();
                doc.body.classList.remove('sidebar-open');
                const style = doc.createElement('link');
                style.rel = 'stylesheet';
                style.href = 'http://localhost/css/' + (name === 'enrollment' ? 'enrollment-create.css' : 'profile.css');
                doc.head.insertBefore(style, doc.querySelector('link[href*="dtc-layout.css"]'));
                doc.querySelector('.content-header .container-fluid').innerHTML = '<div class="dtc-page-header d-flex justify-content-between flex-wrap"><h4>' + name + '</h4><a class="btn btn-secondary" href="#">Back to list</a></div>';
                const fields = Array.from({ length: 8 }, (_, i) => '<div class="form-group"><label for="field-' + i + '">Account detail ' + i + '</label><input class="form-control" id="field-' + i + '" value="Sample value"><p class="text-muted">Helper text or validation message</p></div>').join('');
                const card = '<div class="card ' + (name === 'enrollment' ? 'dtc-enrollment-create-card' : '') + '"><div class="card-body"><form onsubmit="return false">' + fields + '<button type="button" id="last-action" class="btn btn-primary">Save changes</button></form></div></div>';
                const guide = name === 'enrollment' ? '<div class="dtc-enrollment-guide-column"><div class="card dtc-enrollment-guide-card"><div class="card-body">After you submit</div></div></div>' : '';
                doc.querySelector('.content > .container-fluid').innerHTML = wrapper + card + '</div>' + guide + '</div>';
                return '<!doctype html>' + doc.documentElement.outerHTML;
            }, { shell, name, wrapper: wrappers[name] });
            await page.setContent(markup);
            await page.addStyleTag({ content: '*,*::before,*::after{transition:none!important;animation:none!important}' });
            await page.evaluate(dark => {
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.toggle('sidebar-collapse', innerWidth < 992);
            }, dark);
            const container = await page.locator('.content > .container-fluid').boundingBox();
            const cards = await page.locator('.content .card').all();
            const first = await cards[0].boundingBox();
            const last = await cards[cards.length - 1].boundingBox();
            assert.ok(Math.abs(first.x - container.x) < 1, `${name}/${width}: left edge`);
            assert.ok(Math.abs(last.x + last.width - container.x - container.width) < 1, `${name}/${width}: right edge`);
            assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${name}/${width}: no overflow`);
            await page.screenshot({ path: path.join(testing, `page-container-${name}-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
            const action = await page.locator('#last-action').boundingBox();
            const footer = await page.locator('.main-footer').boundingBox();
            assert.ok(action.y + action.height <= footer.y, `${name}/${width}: footer clearance`);
            await page.locator('#last-action').click({ timeout: 2000 });
            await page.close();
        }
        console.log('PASS: 18 page-container fixtures at 320/768/1280px in light/dark modes.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
