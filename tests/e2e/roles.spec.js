const { test, expect, signIn } = require('./fixture');
const { randomUUID } = require('node:crypto');

const screens = {
    admin: ['/admin/users', '/admin/programs', '/admin/timetables', '/admin/settings',
        '/admin/settings/audit-logs', '/admin/settings/backup',
        '/reports/payments', '/staff/entrance-examinations'],
    registrar: ['/registrar/applications', '/staff/entrance-examinations', '/registrar/students',
        '/registrar/imports', '/registrar/enrollments', '/registrar/documents',
        '/registrar/appointments', '/registrar/appointments/slots', '/registrar/appointments/services'],
    cashier: ['/cashier/payments', '/cashier/document-payments', '/cashier/transactions', '/reports/payments'],
    student: ['/portal/enrollment', '/portal/documents', '/portal/documents/create',
        '/portal/advising', '/portal/transactions'],
    alumni: ['/portal/documents', '/portal/documents/create', '/portal/advising', '/portal/transactions'],
    new_applicant: ['/portal/application', '/portal/enrollment/create', '/portal/advising'],
};

async function logout(page) {
    if (page.viewportSize().width < 992 && !await page.locator('body.sidebar-open').count())
        await page.locator('[data-widget="pushmenu"]').first().click();
    const button = page.locator('[data-dtc-confirm-form="#logout-form"]');
    if (!await button.isVisible()) await page.locator('#dtcSidebarProfileToggle').click();
    await button.click();
    await expect(page.locator('#dtcConfirmOk')).toHaveText('Log out');
    await page.locator('#dtcConfirmOk').click();
    await page.waitForURL('/');
}

for (const [role, routes] of Object.entries(screens)) {
    test(role + ' U01 U02 U47 U50 FR-01 role navigation and session revocation', async ({ page, colorScheme }, info) => {
        const staff = ['admin', 'registrar', 'cashier'].includes(role);
        const home = '/' + (staff ? role : 'portal') + '/dashboard';
        await signIn(page, 'browser-' + role + '@example.test');
        await expect(page).toHaveURL(home);
        const forbidden = role === 'admin' ? '/portal/dashboard' : '/admin/users';
        expect((await page.request.get(forbidden, { maxRedirects: 0 })).status()).toBe(403);
        if (role === 'admin') {
            const report = await page.request.get('/admin/reports/enrollment');
            expect(report.status()).toBe(200);
            expect(report.headers()['content-type']).toContain('application/pdf');
            expect((await report.body()).subarray(0, 5).toString()).toBe('%PDF-');
        } else {
            expect((await page.request.get('/admin/settings/backup', { maxRedirects: 0 })).status()).toBe(403);
        }
        if (role === 'new_applicant')
            expect((await page.request.get('/portal/documents/create', { maxRedirects: 0 })).status()).toBe(403);

        for (const path of [home, ...routes, '/help', '/notifications', staff ? '/profile' : '/portal/profile']) {
            await test.step(path, async () => {
                if (path !== home) {
                    const response = await page.goto(path, { waitUntil: 'domcontentloaded' });
                    expect.soft(response.status(), path).toBe(200);
                    expect.soft(new URL(page.url()).pathname, path).toBe(path);
                }
                await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden({ timeout: 30000 });
                await expect.soft(page.locator('h1:visible,h2:visible,h3:visible,h4:visible').first(), path).toBeVisible();
                expect.soft(await page.evaluate(() => document.documentElement.classList.contains('dtc-dark')), path)
                    .toBe(colorScheme === 'dark');
                await expect.soft.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth), { message: path })
                    .toBeLessThanOrEqual(1);
                await info.attach(path, { body: await page.screenshot({ fullPage: true }), contentType: 'image/png' });
            });
        }
        await logout(page);
        await page.goto(home);
        await expect(page).toHaveURL('/login');
    });
}

for (const [email, password, message] of [
    ['locked@example.test', undefined, 'Your account is locked'],
    ['browser-student@example.test', 'wrong-password', 'Invalid email or password'],
]) {
    test('U02 FR-01 ' + message, async ({ page }) => {
        await signIn(page, email, password);
        await expect(page).toHaveURL('/login');
        await expect(page.getByText(message, { exact: false }).first()).toBeVisible();
        await page.goto('/portal/dashboard');
        await expect(page).toHaveURL('/login');
    });
}

for (const role of ['student', 'alumni']) {
    test(role + ' U20 U22 U24 U25 U51 FR-02 FR-06 FR-07 submission, assessment and simulated collection', async ({ page }, info) => {
        await signIn(page, 'browser-' + role + '@example.test');
        await page.goto('/portal/documents/create');
        const form = {
            _token: await page.locator('meta[name=csrf-token]').getAttribute('content'),
            operation_key: randomUUID(), document_type: 'tor', copies: '1', payment_method: 'walk_in',
        };
        const invalid = await page.request.post('/portal/documents', { form, headers: { Accept: 'application/json' } });
        expect(invalid.status()).toBe(422);
        expect((await invalid.json()).errors.purpose).toBeTruthy();
        form.purpose = 'QA-' + randomUUID();
        for (let attempt = 0; attempt < 2; attempt++) {
            const response = await page.request.post('/portal/documents', { form, maxRedirects: 0 });
            expect(response.status()).toBe(302);
            expect(new URL(response.headers().location).pathname).toBe('/portal/documents');
        }
        await logout(page);
        await signIn(page, 'browser-registrar@example.test');
        await page.goto('/registrar/documents?search=' + form.purpose);
        await expect(page.locator('.dq-purpose').filter({ hasText: form.purpose })).toHaveCount(1);
        const target = await page.locator('button[data-target^="#assessmentModal"]').getAttribute('data-target');
        const id = target.match(/^#assessmentModal(\d+)$/)[1];
        const headers = { Accept: 'application/json' };
        const token = () => page.locator('meta[name=csrf-token]').getAttribute('content');
        const assessment = await page.request.post('/registrar/documents/' + id + '/assessment', {
            form: { _token: await token(), operation_key: randomUUID(), assessment_version: '0',
                assessment_status: 'complete', fee_confirmed: '1' }, headers, maxRedirects: 0,
        });
        expect(assessment.status()).toBe(302);
        expect(new URL(assessment.headers().location).searchParams.has('claimant_id')).toBe(true);
        const path = '/cashier/document-payments/' + id;
        const payment = { amount_received: '12.25', receipt_no: 'TEST-' + randomUUID() };
        const collect = async amount => page.request.post(path + '/verify-walk-in', {
            form: { ...payment, amount_received: amount, _token: await token() }, headers, maxRedirects: 0,
        });
        expect((await collect('12.25')).status()).toBe(403);
        await logout(page);
        await signIn(page, 'browser-cashier@example.test');
        await page.goto(path);
        const underpaid = await collect('12.24');
        expect(underpaid.status()).toBe(422);
        expect((await underpaid.json()).errors.amount_received).toBeTruthy();
        expect((await collect('12.25')).status()).toBe(302);
        const duplicate = await collect('12.25');
        expect(duplicate.status()).toBe(422);
        expect((await duplicate.json()).errors.payment).toBeTruthy();
        await page.reload();
        await expect(page.getByText(payment.receipt_no, { exact: true })).toBeVisible();
        await info.attach('simulated collection', { body: await page.screenshot({ fullPage: true }), contentType: 'image/png' });
    });
}
