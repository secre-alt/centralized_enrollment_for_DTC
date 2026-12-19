const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
assert.equal(process.env.APP_ENV, 'testing');
assert.equal(process.env.DB_DATABASE, 'dtc_testing');
const base = process.env.BROWSER_BASE_URL;
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
const output = process.env.BROWSER_OUTPUT;
const results = [];
const focusedTransport = process.env.BATCH0_FOCUSED_SESSION_PROBE === '1';
let browser;
async function capture(page, surface) {
    // The original control passed all 140 checks; transport-only diagnosis does not repeat them.
    if (focusedTransport) return;
    for (const theme of ['light', 'dark']) {
        await page.evaluate(theme => {
            localStorage.setItem('dtc-ems-theme', theme);
            document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
            document.body.classList.toggle('dtc-dark', theme === 'dark');
            document.body.classList.toggle('dark-mode', theme === 'dark');
        }, theme);
        const widths = surface.startsWith('settings-') ? [320, 390, 768, 1440, 1562]
            : surface.startsWith('staff-session') || surface === 'staff-validation' ? [320, 390, 768, 1440, 1545] : [320, 390, 768, 1440];
        for (const width of widths) {
            await page.setViewportSize({ width, height: 900 });
            await page.waitForTimeout(450);
            await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden({ timeout: 30000 });
            const geometry = await page.evaluate(() => ({ width: innerWidth, scroll: document.documentElement.scrollWidth }));
            assert.ok(geometry.scroll <= width + 1, JSON.stringify({ surface, theme, geometry }));
            if (surface.startsWith('settings-')) {
                const edges = await page.evaluate(() => {
                    const header = document.querySelector('.dtc-page-header').getBoundingClientRect();
                    const card = document.querySelector('[aria-labelledby="examination-settings-heading"]').getBoundingClientRect();
                    return [Math.abs(header.left - card.left), Math.abs(header.right - card.right)];
                });
                assert.ok(edges.every(edge => edge < 2), JSON.stringify({ surface, theme, width, edges }));
                const fields = await page.locator('.exam-settings-fields .form-control').evaluateAll(controls => controls.map(control => {
                    const rect = control.getBoundingClientRect();
                    return { top: rect.top, height: rect.height, right: rect.right };
                }));
                assert.ok(fields.every(field => field.height >= 44 && field.right <= width), JSON.stringify({ width, fields }));
                if (width >= 992) assert.ok(fields.every(field => Math.abs(field.top - fields[0].top) < 2), JSON.stringify(fields));
                if (width === 768) assert.ok(Math.abs(fields[1].top - fields[2].top) < 2, JSON.stringify(fields));
                const programs = page.locator('.exam-settings-program');
                assert.equal(await programs.count(), 4);
                const selected = programs.filter({ has: page.locator('input:checked') }).first();
                if (await selected.count()) {
                    assert.equal(await selected.evaluate(label => getComputedStyle(label).borderColor === getComputedStyle(label.querySelector('input')).accentColor), true);
                }
            }
            if (surface.startsWith('staff-')) {
                const edges = await page.evaluate(() => {
                    const header = document.querySelector('.dtc-record-header').getBoundingClientRect();
                    const filter = document.querySelector('.exam-workspace .dtc-fl-toolbar').getBoundingClientRect();
                    const card = document.querySelector('.exam-workspace > .card').getBoundingClientRect();
                    return [Math.abs(header.left - card.left), Math.abs(header.right - card.right), Math.abs(filter.left - card.left), Math.abs(filter.right - card.right)];
                });
                assert.ok(edges.every(edge => edge < 2), JSON.stringify({ surface, theme, width, edges }));
                if (await page.locator('.exam-session-editor[open]').count()) {
                    const controls = await page.locator('#exam-session-form .form-control').evaluateAll(inputs => inputs.map(input => {
                        const rect = input.getBoundingClientRect();
                        return { height: rect.height, left: rect.left, right: rect.right, top: rect.top };
                    }));
                    assert.ok(controls.every(control => control.height >= 44 && control.left >= 0 && control.right <= width), JSON.stringify({ width, controls }));
                    if (width >= 1200) {
                        assert.ok(controls.slice(0, 3).every(control => Math.abs(control.top - controls[0].top) < 2));
                        assert.ok(controls.slice(3, 6).every(control => Math.abs(control.top - controls[3].top) < 2));
                    } else if (width >= 360) {
                        if (width >= 576) assert.ok(Math.abs(controls[0].top - controls[1].top) < 2);
                        assert.ok(Math.abs(controls[4].top - controls[5].top) < 2);
                    }
                    const scheme = await page.locator('#exam-date').evaluate(input => getComputedStyle(input).colorScheme);
                    assert.equal(scheme, theme);
                    await page.getByRole('button', { name: 'Save session', exact: true }).click({ trial: true });
                }
            }
            if (surface.startsWith('staff-') && width >= 1280) {
                const columns = await page.locator('.exam-records').evaluateAll(tables => tables.map(table => [...table.querySelectorAll('thead th')].map(th => th.getBoundingClientRect().left)));
                assert.ok(columns[0].every((left, index) => Math.abs(left - columns[1][index]) < 2), 'Both tables must share column edges');
                const alignment = await page.locator('.exam-records th:last-child, .exam-records td:last-child:not([colspan])').evaluateAll(cells => cells.map(cell => getComputedStyle(cell).textAlign));
                assert.ok(alignment.every(value => value === 'right'), 'Actions and Attempts headers and cells must align right');
            }
            if (surface.startsWith('staff-') && width < 1280) {
                const cells = await page.locator('.exam-records tbody tr').first().locator('td').evaluateAll(nodes => nodes.map(node => { const r = node.getBoundingClientRect(); return { left: r.left, right: r.right }; }));
                assert.ok(cells.every(cell => cell.left >= 0 && cell.right <= width), 'Mobile record cells must fit');
            }
            if (surface.startsWith('status-')) {
                const edges = await page.locator('.status-lookup-page').evaluate(container => {
                    const bounds = container.getBoundingClientRect();
                    return [...container.querySelectorAll(':scope > header, :scope > .wiz-panel')].map(element => {
                        const rect = element.getBoundingClientRect();
                        return { left: Math.abs(rect.left - bounds.left), right: Math.abs(rect.right - bounds.right) };
                    });
                });
                assert.ok(edges.every(edge => edge.left < 2 && edge.right < 2), JSON.stringify({ surface, theme, width, edges }));
            }
            if (surface.startsWith('public-')) {
                const edges = await page.locator('.exam-public').evaluate(container => {
                    const bounds = container.getBoundingClientRect();
                    return [...container.querySelectorAll(':scope > header, :scope > .dr-grid')].map(element => {
                        const rect = element.getBoundingClientRect();
                        return { left: Math.abs(rect.left - bounds.left), right: Math.abs(rect.right - bounds.right) };
                    });
                });
                assert.equal(edges.length, 2);
                assert.ok(edges.every(edge => edge.left < 2 && edge.right < 2), JSON.stringify({ surface, theme, width, edges }));
            }
            if (surface.startsWith('status-') || surface.startsWith('public-')) {
                const edges = await page.evaluate(() => {
                    const navbar = document.querySelector('.public-navbar-container').getBoundingClientRect();
                    const content = document.querySelector('.status-lookup-page, .exam-public').getBoundingClientRect();
                    return [Math.abs(navbar.left - content.left), Math.abs(navbar.right - content.right)];
                });
                assert.ok(edges.every(edge => edge < 2), JSON.stringify({ surface, theme, width, edges }));
            }
            await page.evaluate(() => scrollTo(0, document.documentElement.scrollHeight));
            const lastControl = page.locator('main button:visible:not(.sr-only), main a.wiz-btn:visible, .content-wrapper button:visible:not(.sr-only), .content-wrapper summary:visible, .content-wrapper a.dtc-fl-clear:visible').last();
            if (await lastControl.count()) {
                await lastControl.scrollIntoViewIfNeeded();
                await lastControl.click({ trial: true });
            }
            await page.evaluate(() => scrollTo(0, 0));
            // The unchanged control supplies these 140 PNGs; retain every check and delay here.
            results.push({ surface, theme, width, geometry });
        }
    }
}
async function confirm(page, trigger, label) {
    await page.locator(trigger).click();
    const dialog = page.locator('.dtc-confirm-modal:visible');
    await expect(dialog).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
    await expect(page.locator(trigger)).toBeFocused();
    await page.locator(trigger).click();
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), dialog.getByRole('button', { name: label, exact: true }).click()]);
}
(async () => {
    browser = await chromium.launch({ channel: process.env.BROWSER_CHANNEL || 'msedge', headless: true, args: ['--disable-gpu', '--in-process-gpu'] });
    fs.writeFileSync(path.join(output, 'browser-environment.json'), JSON.stringify({
        browserVersion: browser.version(), channel: process.env.BROWSER_CHANNEL || 'msedge',
        focusedTransport,
        nodeVersion: process.version, platform: process.platform,
        fixture: 'Audit-only copied examination journey; synthetic dtc_testing records; file sessions.',
    }, null, 2));
    const publicContext = await browser.newContext({ reducedMotion: 'reduce' });
    const applicant = await publicContext.newPage();
    applicant.setDefaultTimeout(30000);
    applicant.setDefaultNavigationTimeout(90000);
    await applicant.goto(base + '/apply/examination/access/' + process.env.BROWSER_EXAM_TOKEN, { waitUntil: 'domcontentloaded' });
    await Promise.all([applicant.waitForNavigation({ waitUntil: 'domcontentloaded' }), applicant.getByRole('button', { name: 'Continue to examination' }).click()]);
    await expect(applicant.getByRole('heading', { name: 'Entrance examination', exact: true })).toBeVisible();
    const consumedLink = await publicContext.newPage();
    const consumedResponse = await consumedLink.goto(base + '/apply/examination/access/' + process.env.BROWSER_EXAM_TOKEN, { waitUntil: 'domcontentloaded' });
    assert.equal(consumedResponse.status(), 410);
    await expect(consumedLink.getByRole('link', { name: 'Check application status' })).toBeVisible();
    await consumedLink.close();
    const fallbackContext = await browser.newContext({ javaScriptEnabled: false, storageState: await publicContext.storageState() });
    const fallback = await fallbackContext.newPage();
    await fallback.goto(base + '/apply/examination', { waitUntil: 'domcontentloaded' });
    await expect(fallback.locator('#session_id')).toBeVisible();
    await expect(fallback.locator('[data-advising-enhancement]')).toBeHidden();
    await fallback.locator('#session_id').selectOption(process.env.BROWSER_EXAM_SESSION);
    assert.deepEqual(await fallback.locator('#exam-booking').evaluate(form => new FormData(form).getAll('session_id')), [process.env.BROWSER_EXAM_SESSION]);
    await expect(fallback.getByRole('button', { name: 'Request appointment', exact: true })).toHaveAttribute('type', 'submit');
    await fallbackContext.close();
    await expect(applicant.locator('#session_id')).toBeDisabled();
    await expect(applicant.locator('[data-advising-slot-picker]')).toBeVisible();
    await capture(applicant, 'public-available');
    const sessionInput = applicant.locator(`input[type="radio"][name="session_id"][value="${process.env.BROWSER_EXAM_SESSION}"]`);
    await sessionInput.focus();
    await applicant.keyboard.press('Space');
    await expect(sessionInput).toBeChecked();
    await expect(applicant.locator('[data-advising-picked]')).toContainText('9:00 AM to 10:00 AM');
    await applicant.locator('[data-calendar-next]').click();
    const nextMonthDate = applicant.locator('[data-calendar-month]:visible input[name="appointment_date"]:not(:disabled)').first();
    await nextMonthDate.focus();
    await applicant.keyboard.press('Space');
    await expect(sessionInput).not.toBeChecked();
    assert.equal(await applicant.locator('#exam-booking').evaluate(form => form.checkValidity()), false);
    await applicant.locator('[data-calendar-prev]').click();
    const originalDate = await sessionInput.locator('xpath=ancestor::*[@data-advising-date-panel]').getAttribute('data-advising-date-panel');
    await applicant.locator(`input[name="appointment_date"][value="${originalDate}"]`).focus();
    await applicant.keyboard.press('Space');
    await sessionInput.focus();
    await applicant.keyboard.press('Space');
    assert.deepEqual(await applicant.locator('#exam-booking').evaluate(form => new FormData(form).getAll('session_id')), [process.env.BROWSER_EXAM_SESSION]);
    await capture(applicant, 'public-selected');
    await confirm(applicant, '[data-dtc-confirm][data-dtc-confirm-form="#exam-booking"]', 'Submit');
    await expect(applicant.getByText('Awaiting Admin / Registrar approval', { exact: true })).toBeVisible();
    const staffContext = await browser.newContext({ reducedMotion: 'reduce' });
    const staff = await staffContext.newPage();
    staff.setDefaultNavigationTimeout(90000);
    await staff.goto(base + '/login', { waitUntil: 'domcontentloaded' });
    await staff.locator('input[name="email"]:visible').fill(process.env.BROWSER_STAFF_EMAIL);
    await staff.locator('input[name="password"]:visible').fill(process.env.BROWSER_PASSWORD);
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.locator('form:has(input[name="password"]) button[type="submit"]').click()]);
    const response = await staff.goto(base + '/staff/entrance-examinations', { waitUntil: 'domcontentloaded' });
    assert.equal(response.status(), 200);
    await capture(staff, 'staff-pending');
    await expect(staff.locator('#examinationFilters')).toBeHidden();
    await staff.getByRole('button', { name: 'Filters', exact: true }).click();
    await expect(staff.locator('#examinationFilters')).toBeVisible();
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.locator('#exam-filter').selectOption(process.env.BROWSER_EXAM_SESSION)]);
    await expect(staff.locator('#exam-filter')).toHaveValue(process.env.BROWSER_EXAM_SESSION);
    assert.equal(new URL(staff.url()).searchParams.get('session'), process.env.BROWSER_EXAM_SESSION);
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.getByRole('link', { name: 'Reset', exact: true }).click()]);
    await expect(staff.locator('#exam-filter')).toHaveValue('');
    const search = staff.getByRole('searchbox', { name: 'Search applicant or reference' });
    await search.fill('EXAM-BROWSER-COMPLETED');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), search.press('Enter')]);
    await expect(staff.locator('.exam-records').first().locator('tbody tr')).toHaveCount(1);
    await expect(staff.locator('.exam-records').first()).toContainText('EXAM-BROWSER-COMPLETED');
    await search.fill('Browser Applicant');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), search.press('Enter')]);
    await expect(staff.locator('.exam-records').first().locator('tbody tr')).toHaveCount(2);
    await search.fill('nonexistent%_');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), search.press('Enter')]);
    await expect(staff.locator('.exam-records').first()).toContainText('No examination bookings match this filter.');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.getByRole('link', { name: 'Clear search', exact: true }).click()]);
    await expect(search).toHaveValue('');
    await staff.getByRole('button', { name: 'Filters', exact: true }).click();
    await capture(staff, 'staff-filters');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.locator('#exam-status-filter').selectOption('completed')]);
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.locator('#exam-result-filter').selectOption('awaiting')]);
    await expect(staff.locator('.exam-records').first().locator('tbody tr')).toHaveCount(1);
    await expect(staff.locator('.dtc-fl-count')).toHaveText('2');
    await capture(staff, 'staff-filtered');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.getByRole('link', { name: 'Reset', exact: true }).click()]);
    await expect(staff.locator('#examinationFilters')).toBeHidden();
    await staff.locator('.exam-session-editor > summary').focus();
    await staff.keyboard.press('Enter');
    await expect(staff.locator('#exam-session-form')).toBeVisible();
    await expect(staff.locator('#exam-semester')).toHaveValue('2');
    assert.equal(await staff.locator('#exam-session-form').evaluate(form => form.checkValidity()), false);
    await capture(staff, 'staff-session-empty');
    await staff.locator('#exam-year').fill('2026-2027');
    await staff.locator('#exam-semester').selectOption('2');
    await staff.locator('#exam-program').selectOption({ index: 1 });
    await staff.locator('#exam-date').fill('2000-01-01');
    await staff.locator('#exam-start').fill('09:00');
    await staff.locator('#exam-end').fill('10:00');
    await staff.locator('#exam-venue').fill('Retained room');
    await staff.locator('#exam-capacity').fill('10');
    await staff.locator('#exam-instructions').fill('Bring identification. <script>not executable</script>');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.getByRole('button', { name: 'Save session', exact: true }).click()]);
    await expect(staff.locator('[data-exam-errors]')).toBeFocused();
    await expect(staff.locator('#exam-date')).toHaveAttribute('aria-invalid', 'true');
    await expect(staff.locator('#exam-venue')).toHaveValue('Retained room');
    await expect(staff.locator('#exam-semester')).toHaveValue('2');
    await expect(staff.locator('#exam-instructions')).toHaveValue('Bring identification. <script>not executable</script>');
    await capture(staff, 'staff-validation');
    const resultForm = staff.locator('form[id^="exam-result-"]');
    await resultForm.locator('..').locator('summary').click();
    await resultForm.locator('select[name="outcome"]').selectOption('passed');
    await resultForm.locator('textarea[name="reason"]').fill('   ');
    await confirm(staff, 'form[id^="exam-result-"] [data-dtc-confirm]', 'Record');
    await expect(staff.locator('[data-exam-errors]')).toBeFocused();
    await expect(staff.locator('form[id^="exam-result-"] select[name="outcome"]')).toHaveValue('passed');
    await expect(staff.locator('form[id^="exam-result-"] textarea')).toHaveAttribute('aria-invalid', 'true');
    await expect(staff.locator('details[open]')).toHaveCount(1);
    await capture(staff, 'staff-result-error');
    await confirm(staff, 'form[id^="exam-booking-"] [data-dtc-confirm]', 'Approve');
    await applicant.reload({ waitUntil: 'domcontentloaded' });
    await expect(applicant.getByText('Awaiting Admin / Registrar approval', { exact: true })).toHaveCount(0);
    await expect(applicant.getByText('No result has been released.', { exact: false })).toBeVisible();
    await capture(applicant, 'public-confirmed');
    const trackingContext = await browser.newContext({ reducedMotion: 'reduce' });
    const tracking = await trackingContext.newPage();
    tracking.setDefaultNavigationTimeout(90000);
    await tracking.goto(base + '/apply/status', { waitUntil: 'domcontentloaded' });
    await tracking.locator('#reference_no').fill(process.env.BROWSER_APPLICANT_REFERENCE);
    await tracking.locator('#email').fill(process.env.BROWSER_APPLICANT_EMAIL);
    await Promise.all([tracking.waitForNavigation({ waitUntil: 'domcontentloaded' }), tracking.getByRole('button', { name: 'Check application status' }).click()]);
    await expect(tracking.getByText('Examination room A', { exact: true })).toHaveCount(0);
    await capture(tracking, 'status-manual');
    await Promise.all([tracking.waitForNavigation({ waitUntil: 'domcontentloaded' }), tracking.getByRole('button', { name: 'Email my private examination link' }).click()]);
    await expect(tracking.getByRole('status')).toContainText('If this application is eligible');
    await tracking.goto(process.env.BROWSER_STATUS_URL, { waitUntil: 'domcontentloaded' });
    await expect(tracking.getByText('Examination room A', { exact: true })).toBeVisible();
    await capture(tracking, 'status-signed');
    await applicant.goto(base + '/apply/status', { waitUntil: 'domcontentloaded' });
    await applicant.locator('#reference_no').fill(process.env.BROWSER_APPLICANT_REFERENCE);
    await applicant.locator('#email').fill(process.env.BROWSER_APPLICANT_EMAIL);
    await Promise.all([applicant.waitForNavigation({ waitUntil: 'domcontentloaded' }), applicant.getByRole('button', { name: 'Check application status' }).click()]);
    await expect(applicant.getByRole('link', { name: 'Track my examination appointment' })).toBeVisible();
    await capture(applicant, 'status-session');
    await trackingContext.close();
    const noScriptContext = await browser.newContext({ javaScriptEnabled: false });
    const noScript = await noScriptContext.newPage();
    noScript.setDefaultNavigationTimeout(90000);
    await noScript.goto(base + '/apply/status', { waitUntil: 'domcontentloaded' });
    await noScript.locator('#reference_no').fill(process.env.BROWSER_APPLICANT_REFERENCE);
    await noScript.locator('#email').fill(process.env.BROWSER_APPLICANT_EMAIL);
    await Promise.all([noScript.waitForNavigation({ waitUntil: 'domcontentloaded' }), noScript.getByRole('button', { name: 'Check application status' }).click()]);
    await expect(noScript.getByRole('heading', { name: 'Entrance examination appointment', exact: true })).toBeVisible();
    await Promise.all([noScript.waitForNavigation({ waitUntil: 'domcontentloaded' }), noScript.getByRole('button', { name: 'Email my private examination link' }).click()]);
    await expect(noScript.getByRole('status')).toContainText('If this application is eligible');
    await noScriptContext.close();
    await staff.goto(base + '/admin/settings/academic', { waitUntil: 'domcontentloaded' });
    const settingsForm = staff.locator('#examination-settings-form');
    await capture(staff, 'settings-unconfigured');
    for (const label of await settingsForm.locator('label[for^="exam-policy-program-"]').all()) await label.click();
    await settingsForm.locator('[name="distinct_verifier"]').selectOption('1');
    await settingsForm.locator('[name="access_minutes"]').fill('60');
    await settingsForm.locator('[name="session_minutes"]').fill('30');
    await settingsForm.locator('label[for="exam-intake-enabled"]').click();
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), settingsForm.getByRole('button', { name: 'Save examination settings' }).click()]);
    await expect(settingsForm.locator('#exam-intake-enabled')).toBeChecked();
    await expect(settingsForm.locator('[name="access_minutes"]')).toHaveValue('60');
    await capture(staff, 'settings-examination');
    await Promise.all([staff.waitForNavigation({ waitUntil: 'domcontentloaded' }), staff.getByRole('button', { name: 'Disable new examination intake' }).click()]);
    await expect(settingsForm.locator('#exam-intake-enabled')).not.toBeChecked();
    await capture(staff, 'settings-disabled');
    await expect(settingsForm.locator('[name="access_minutes"]')).toHaveValue('60');
    const registrarContext = await browser.newContext({ reducedMotion: 'reduce' });
    const registrar = await registrarContext.newPage();
    registrar.setDefaultNavigationTimeout(90000);
    await registrar.goto(base + '/login', { waitUntil: 'domcontentloaded' });
    await registrar.locator('input[name="email"]:visible').fill(process.env.BROWSER_REGISTRAR_EMAIL);
    await registrar.locator('input[name="password"]:visible').fill(process.env.BROWSER_PASSWORD);
    await Promise.all([registrar.waitForNavigation({ waitUntil: 'domcontentloaded' }), registrar.locator('form:has(input[name="password"]) button[type="submit"]').click()]);
    const registrarResponse = await registrar.goto(base + '/staff/entrance-examinations', { waitUntil: 'domcontentloaded' });
    assert.equal(registrarResponse.status(), 200);
    await expect(registrar.locator('.exam-records').first().getByText('Confirmed', { exact: true })).toBeVisible();
    await registrar.locator('.exam-session-editor > summary').click();
    await expect(registrar.locator('#exam-semester')).toHaveValue('2');
    await registrar.locator('#exam-program').selectOption({ index: 1 });
    await registrar.locator('#exam-date').fill(process.env.BROWSER_EXAM_NEW_DATE);
    await registrar.locator('#exam-start').fill('13:00');
    await registrar.locator('#exam-end').fill('14:00');
    await registrar.locator('#exam-venue').fill('Registrar browser room');
    await registrar.locator('#exam-capacity').fill('25');
    await capture(registrar, 'staff-session-registrar');
    fs.writeFileSync(path.join(output, 'viewport-results.json'), JSON.stringify(results, null, 2));
    const AxeBuilder = require('@axe-core/playwright').default;
    const axeResults = [];
    for (const theme of ['light', 'dark']) {
        await registrar.evaluate(theme => {
            localStorage.setItem('dtc-ems-theme', theme);
            document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
            document.body.classList.toggle('dtc-dark', theme === 'dark');
            document.body.classList.toggle('dark-mode', theme === 'dark');
        }, theme);
        for (const width of [320, 375, 430, 768, 1366, 1920]) {
            await registrar.setViewportSize({width, height:900});
            const result = await new AxeBuilder({page:registrar}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
            axeResults.push({theme,width,violations:result.violations,passes:result.passes.length,incomplete:result.incomplete.length});
            await registrar.screenshot({path:path.join(output,`registrar-axe-${theme}-${width}.png`),fullPage:true});
            fs.writeFileSync(path.join(output,'accessibility-results.json'),JSON.stringify(axeResults,null,2));
        }
    }
    fs.writeFileSync(path.join(output,'accessibility-results.json'),JSON.stringify(axeResults,null,2));
    const ordering = [];
    // Hold delivery of the POST redirect while the same cookie jar makes a real polling request.
    await registrar.route('**/staff/entrance-examinations/sessions', async route => {
        assert.equal(route.request().method(), 'POST');
        ordering.push({event:'post-start', time:Date.now()});
        const response = await route.fetch({maxRedirects:0});
        ordering.push({event:'post-returned', status:response.status(), time:Date.now()});
        assert.equal(response.status(), 302);
        assert.equal(new URL(response.headers().location, base).pathname, '/staff/entrance-examinations');
        ordering.push({event:'poll-start', time:Date.now()});
        const poll = await registrarContext.request.get(base + '/notifications/poll', {maxRedirects:0});
        assert.equal(poll.status(), 200);
        ordering.push({event:'poll-returned', status:poll.status(), time:Date.now()});
        fs.writeFileSync(path.join(output, 'interleaved-poll.json'), JSON.stringify({ordering, sessionDriver:'file', scope:'Forced POST/poll/redirect interleaving, not simultaneous server writes or an original-failure trace.'}, null, 2));
        await route.fulfill({response});
    });
    let redirectDocument = null;
    registrar.on('response', response => {
        if (response.request().isNavigationRequest()
            && new URL(response.url()).pathname === '/staff/entrance-examinations'
            && response.status() === 200) redirectDocument = response;
    });
    await Promise.all([registrar.waitForNavigation({ waitUntil: 'domcontentloaded' }), registrar.getByRole('button', { name: 'Save session', exact: true }).click()]);
    const redirectHtml = redirectDocument ? await redirectDocument.text() : null;
    fs.writeFileSync(path.join(output, 'feedback-proof.json'), JSON.stringify({
        path:new URL(registrar.url()).pathname,
        redirectStatus:redirectDocument?.status() ?? null,
        serverSuccessTextPresent:redirectHtml === null ? null : redirectHtml.includes('Examination session saved.'),
        visibleBodyHasSuccessText:(await registrar.locator('body').innerText()).includes('Examination session saved.'),
        successCount:await registrar.locator('.alert-success').count(),
        successTexts:await registrar.locator('.alert-success').allTextContents(),
        errors:await registrar.locator('[data-exam-errors]').allTextContents(),
    }, null, 2));
    await registrar.screenshot({path:path.join(output,'forced-poll-feedback.png'),fullPage:true});

    await expect(registrar.locator('.alert-success')).toContainText('Examination session saved.');
    fs.writeFileSync(path.join(output, 'results.json'), JSON.stringify(results, null, 2));
    console.log(`PASS: live public booking, staff approval, Escape/focus, ${results.length} full-shell viewport/theme checks`);
})().catch(error => { console.error(error); process.exitCode = 1; }).finally(async () => { await browser?.close(); });
