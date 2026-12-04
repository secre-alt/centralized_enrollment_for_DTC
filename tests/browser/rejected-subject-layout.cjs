const assert = require('node:assert/strict');
const fs = require('node:fs');
const { chromium } = require('@playwright/test');
const view = fs.readFileSync('resources/views/student/enrollment/rejected-subjects.blade.php', 'utf8');
const script = view.match(/<script>([\s\S]*?)<\/script>/)[1];
const css = view.match(/<style>([\s\S]*?)<\/style>/)[1];
let row = view.split('@foreach($subjects as $subject)')[1].split(/\r?\n {16}@endforeach/)[0];
row = row.replace(/@foreach\(\$offerings[\s\S]*?@endforeach/, '<option value="1" data-detail="Same curriculum subject · Regular load treatment (subject to Registrar review).">BTVTED-FSM 1B · MWF 14:00–15:00</option>')
    .replace(/@disabled\([^\n]+/g, '').replace(/@checked\([^\n]+/g, '>')
    .replace(/@if\([\s\S]*?@endif/g, '').replace(/@error\([\s\S]*?@enderror/g, '')
    .replaceAll('{{ $subject->subject_code }}', 'BTEd101')
    .replaceAll('{{ $subject->subject_name }}', 'Introduction to Technical Vocational Education');
const rows = Array.from({ length: 7 }, (_, i) => row.replaceAll('{{ $subject->id }}', String(i + 1))).join('');
const toolbar = view.split('<div class="replacement-toolbar')[1].split('@foreach($subjects')[0];
const output = 'storage/framework/testing/rejected-subject-layout';
fs.mkdirSync(output, { recursive: true });
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const page = await browser.newPage();
        const addCss = content => page.evaluate(content => { const style = document.createElement('style'); style.textContent = content; document.head.appendChild(style); }, content);
        await page.setContent(`<body class="sidebar-mini layout-fixed layout-navbar-fixed"><div class="wrapper">
            <nav class="main-header navbar">DTC EMS · My portal</nav><aside class="main-sidebar">Enrollment</aside>
            <div class="content-wrapper"><section class="content-header"><div class="container-fluid"><div class="dtc-page-header"><div><a href="#" class="dtc-btn dtc-btn-secondary">← Back to enrollment status</a><h1>Propose subject replacements</h1><p>Tourism Management · 2026–2027 · Semester 1</p></div></div></div></section>
            <section class="content"><div class="container-fluid replacement-page"><div class="alert alert-info">No additional payment needed. Your verified payment stays with this enrollment.</div><form><div class="card"><div class="card-header">1. Choose replacement sections</div><div class="card-body">
            <div class="replacement-toolbar${toolbar}${rows}<div class="replacement-review"><h2 class="h5">2. Explain and confirm</h2><label for="reason">Reason for these replacements</label><textarea id="reason" class="form-control" rows="3"></textarea><label><input type="checkbox" id="confirm-choices"> I understand these are proposed choices.</label></div><div class="replacement-actions"><button type="button" class="dtc-btn dtc-btn-primary">Submit choices for review</button><p>Your enrollment changes only after staff review.</p></div>
            </div></div></form></div></section></div><footer class="main-footer"><div class="dtc-footer-content"><span>© 2026 Danao Technological College</span><span>Centralized Enrollment Management System</span></div></footer></div></body>`);
        for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/dtc-dark-global.css', 'public/css/utilities.css', 'public/css/responsive.css']) await addCss(fs.readFileSync(file, 'utf8'));
        await addCss(css);
        for (const file of ['public/css/dtc-layout.css', 'public/css/portal-modals.css', 'public/css/confirmation-dialogs.css']) await addCss(fs.readFileSync(file, 'utf8'));
        await page.addScriptTag({ content: script });
        await page.screenshot({ path: `${output}/initial.png` });
        await page.locator('label[for="select-all-subjects"]').click();
        assert.equal(await page.locator('[data-replacement-state]').first().textContent(), 'Section chosen');
        await page.locator('#replacement-1').selectOption('1');
        assert.equal(await page.locator('[data-replacement-state]').first().textContent(), 'Section chosen');
        assert.match(await page.locator('#replacement-detail-1').textContent(), /Regular load treatment/);
        assert.equal(await page.locator('#subject-ready-count').textContent(), '7 of 7 replacement sections chosen');
        for (const width of [375, 768, 1440]) for (const theme of ['light', 'dark']) {
            await page.setViewportSize({ width, height: 850 });
            await page.evaluate(width => document.body.classList.toggle('sidebar-collapse', width < 992), width);
            await page.waitForFunction(width => width >= 992 || document.querySelector('.main-sidebar').getBoundingClientRect().right <= 1, width);
            await page.evaluate(theme => document.body.classList.toggle('dtc-dark', theme === 'dark'), theme);
            await page.waitForFunction(() => {
                const probe = document.createElement('span'); probe.style.color = 'var(--dtc-primary)'; document.body.append(probe);
                const primary = getComputedStyle(probe).color; probe.remove();
                return getComputedStyle(document.querySelector('#affected-1').nextElementSibling, '::before').backgroundColor === primary;
            });
            await page.evaluate(() => scrollTo(0, 0));
            const bounds = await page.evaluate(() => {
                const header = document.querySelector('.dtc-page-header').getBoundingClientRect();
                const card = document.querySelector('.replacement-page .card').getBoundingClientRect();
                return { overflow: document.documentElement.scrollWidth > innerWidth, left: Math.abs(header.left - card.left), right: Math.abs(header.right - card.right), clearsHeader: header.top >= document.querySelector('.main-header').getBoundingClientRect().bottom };
            });
            assert.equal(bounds.overflow, false, `${width}/${theme} overflow`);
            assert.equal(bounds.clearsHeader, true, `${width}/${theme} header clearance`);
            assert.ok(bounds.left < 2 && bounds.right < 2, `${width}/${theme} container alignment`);
            const checkedColor = await page.locator('#affected-1').evaluate(el => getComputedStyle(el.nextElementSibling, '::before').backgroundColor);
            const primaryColor = await page.evaluate(() => { const el = document.createElement('span'); el.style.color = 'var(--dtc-primary)'; document.body.append(el); const color = getComputedStyle(el).color; el.remove(); return color; });
            assert.equal(checkedColor, primaryColor);
            await page.screenshot({ path: `${output}/${width}-${theme}.png` });
            await page.evaluate(() => scrollTo(0, document.body.scrollHeight));
            const button = page.getByRole('button', { name: 'Submit choices for review' });
            await button.click({ trial: true });
            assert.ok(await button.evaluate(el => el.getBoundingClientRect().bottom <= document.querySelector('.main-footer').getBoundingClientRect().top), `${width}/${theme} footer clearance`);
            await page.screenshot({ path: `${output}/${width}-${theme}-end.png` });
        }
        console.log('PASS: rendered shell fixture at mobile/tablet/desktop in both themes; progress, selected token, alignment, no overflow and footer clearance.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
