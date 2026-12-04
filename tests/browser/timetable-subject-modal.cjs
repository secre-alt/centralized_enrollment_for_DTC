const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('assert');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const page = await browser.newPage();
        const fields = ['Instructor', 'Meeting days', 'Minutes per meeting', 'Required facility', 'Room', 'Start', 'End'].map((label, index) => `<label>${label}${[0, 1, 3, 4].includes(index) ? `<select class="form-control"><option>Choose ${label.toLowerCase()}</option>${Array.from({ length: 30 }, (_, i) => `<option value="${i}">Fictional - Instructor ${i} (ID ${i})</option>`).join('')}</select>` : `<input class="form-control" type="${index > 4 ? 'time' : 'number'}">`}</label>`).join('');
        await page.setContent(`<div class="wrapper"><nav class="main-header navbar">DTC EMS</nav><aside class="main-sidebar">Timetables</aside><main class="content-wrapper"><div class="tt-workspace"><button id="edit" data-toggle="modal" data-target="#tt-subject-modal-0">Edit BTEd101</button><form id="editor"><div class="modal fade" id="tt-subject-modal-0" tabindex="-1" role="dialog" aria-labelledby="subject-title"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h2 class="modal-title" id="subject-title">Edit BTEd101</h2><button class="close" type="button" data-dismiss="modal" aria-label="Close">×</button></div><div class="modal-body"><div class="tt-subject tt-needs-attention"><div class="tt-subject-title"><strong>BTEd101</strong><span class="tt-attention-label">Needs attention</span><span>Introduction to Technical Vocational Education · 3.0 units · CSV subject ID: 128</span></div><div class="tt-grid">${fields}</div><p class="tt-issue">Choose an available instructor, room and time.</p></div></div><div class="modal-footer u-gap-8"><button type="button" class="dtc-btn dtc-btn-secondary" data-dismiss="modal">Done</button><button type="submit" name="action" value="review" class="dtc-btn dtc-btn-primary">Save draft</button></div></div></div></div></form></div></main><footer class="main-footer">Danao Technological College</footer></div>`);
        await page.evaluate(() => document.body.classList.add('sidebar-mini', 'sidebar-collapse'));
        for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/dtc-dark-global.css', 'public/css/utilities.css', 'public/css/responsive.css', 'public/css/timetables.css', 'public/css/dtc-layout.css', 'public/css/portal-modals.css']) await page.evaluate(css => {
            const style = document.createElement('style'); style.textContent = css; document.head.appendChild(style);
        }, fs.readFileSync(file, 'utf8'));
        for (const file of ['public/vendor/jquery/jquery.min.js', 'public/vendor/bootstrap/js/bootstrap.bundle.min.js']) await page.addScriptTag({ content: fs.readFileSync(file, 'utf8') });
        await page.evaluate(() => {
            const editor = document.getElementById('editor');
            editor.id = 'tt-edit-form';
            editor.dataset.availabilityUrl = 'http://timetable.test/availability';
            editor.insertAdjacentHTML('afterbegin', '<input type="hidden" name="_subject_index"><input type="hidden" name="rows[0][subject_id]" value="128">');
            const grid = editor.querySelector('.tt-grid');
            grid.dataset.subjectIndex = '0';
            ['instructor_id', 'pattern', 'minutes', 'facility', 'room_id', 'start', 'end'].forEach((name, index) => {
                grid.querySelectorAll('input,select')[index].name = 'rows[0][' + name + ']';
            });
            grid.querySelectorAll('label')[4].insertAdjacentHTML('beforeend', '<span class="tt-help tt-room-status" role="status"></span>');
            const labels = Array.from(grid.querySelectorAll('label'));
            [1, 2, 5, 6, 0, 3, 4].forEach(index => grid.appendChild(labels[index]));
        });
        let checks = 0;
        let failPreview = false;
        await page.route('http://timetable.test/availability', route => {
            checks++;
            assert(route.request().postData().includes('rows[0][subject_id]'));
            if (failPreview) return route.fulfill({ status: 422, json: { errors: { rows: ['Set valid meeting times.'] } }, headers: { 'Access-Control-Allow-Origin': '*' } });
            return route.fulfill({ json: { rooms: [{ id: '0', issue: null, availability_issue: null, suitability_issue: null }, { id: '1', issue: 'The room capacity or facility does not meet this class requirement.', availability_issue: null, suitability_issue: 'Insufficient capacity: 10 seats for a section of 30.' }] }, headers: { 'Access-Control-Allow-Origin': '*' } });
        });
        await page.addScriptTag({ content: fs.readFileSync('public/js/timetable-review.js', 'utf8') });
        await page.evaluate(() => document.dispatchEvent(new Event('DOMContentLoaded')));
        await page.locator('#edit').click();
        await page.waitForFunction(() => document.activeElement.id === 'tt-subject-modal-0');
        assert((await page.locator('.tt-room-status').textContent()).includes('Not checked'));
        assert.equal(checks, 0);
        await page.locator('select').nth(0).selectOption('0');
        await page.locator('select').nth(1).selectOption('0');
        await page.locator('input[type="number"]').fill('60');
        await page.locator('select').nth(2).selectOption('0');
        await page.locator('input[type="time"]').nth(0).fill('08:00');
        await page.locator('input[type="time"]').nth(1).fill('09:00');
        await page.locator('select').nth(3).selectOption('0');
        await page.waitForFunction(() => document.querySelector('.tt-room-status').dataset.state === 'available');
        await page.locator('select').nth(3).selectOption('1');
        await page.waitForFunction(() => document.querySelector('.tt-room-status').dataset.state === 'conflict');
        assert((await page.locator('.tt-room-status').textContent()).includes('Free for these recurring meetings'));
        assert((await page.locator('.tt-room-status').textContent()).includes('Insufficient capacity'));
        assert.equal(await page.locator('select').nth(3).inputValue(), '1');
        failPreview = true;
        await page.locator('input[type="number"]').fill('90');
        await page.waitForFunction(() => document.querySelector('.tt-room-status').textContent.includes('Set valid meeting times.'));
        assert.equal(await page.locator('select').nth(3).inputValue(), '1');
        failPreview = false;
        await page.locator('input[type="number"]').fill('60');
        await page.waitForFunction(() => document.querySelector('.tt-room-status').dataset.state === 'conflict');
        fs.mkdirSync('storage/framework/testing/timetables-layout', { recursive: true });
        for (const width of [375, 768, 1440]) for (const theme of ['light', 'dark']) {
            await page.setViewportSize({ width, height: 800 });
            await page.evaluate(theme => document.body.classList.toggle('dtc-dark', theme === 'dark'), theme);
            const geometry = await page.locator('.modal').evaluate(modal => {
                const body = modal.querySelector('.modal-body');
                const footer = modal.querySelector('.modal-footer').getBoundingClientRect();
                return { columns: getComputedStyle(modal.querySelector('.tt-grid')).gridTemplateColumns.split(' ').length, overflow: body.scrollWidth > body.clientWidth, footerBottom: footer.bottom, bodyBottom: body.getBoundingClientRect().bottom };
            });
            assert.equal(geometry.columns, width < 576 ? 1 : 2);
            assert.equal(geometry.overflow, false);
            assert(geometry.footerBottom <= 800);
            await page.getByRole('button', { name: 'Save draft', exact: true }).click({ trial: true });
            await page.locator('input[type="time"]').last().scrollIntoViewIfNeeded();
            await page.locator('input[type="time"]').last().click({ trial: true });
            await page.screenshot({ path: `storage/framework/testing/timetables-layout/subject-${width}-${theme}.png` });
        }
        await page.evaluate(() => document.getElementById('tt-edit-form').addEventListener('submit', event => event.preventDefault()));
        await page.getByRole('button', { name: 'Save draft', exact: true }).click();
        assert.equal(await page.locator('input[name="_subject_index"]').inputValue(), '0');
        await page.getByRole('button', { name: 'Done', exact: true }).click();
        await page.locator('.modal').waitFor({ state: 'hidden' });
        await page.waitForFunction(() => document.activeElement.id === 'edit');
        console.log('PASS: room preview states preserve selection; subject modal columns, scrolling, reachable controls and focus restoration (shell fixture with mocked preview)');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
