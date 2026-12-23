const { test: base, expect } = require('@playwright/test');
const assert = require('node:assert/strict');

const test = base.extend({
    page: async ({ page, baseURL, colorScheme }, use, info) => {
        assert.equal(process.env.APP_ENV, 'testing');
        assert.equal(process.env.DB_DATABASE, 'dtc_testing');
        assert.equal(process.env.MAIL_MAILER, 'array');
        assert.equal(process.env.BROWSER_JOURNEY, 'playwright', 'Run npm run qa:e2e');
        assert.match(baseURL, /^http:\/\/127\.0\.0\.1:\d+$/);
        const errors = [], blocked = [], cancelled = [];
        await page.context().route('**/*', route => {
            const url = new URL(route.request().url());
            if (url.origin === baseURL) return route.continue();
            blocked.push(url.origin);
            return route.abort();
        });
        page.on('pageerror', error => errors.push(error.message));
        page.on('console', msg => {
            if (msg.type() === 'error' && !blocked.includes(new URL(msg.location().url || baseURL, baseURL).origin))
                errors.push(msg.text());
        });
        page.on('requestfailed', request => {
            const url = new URL(request.url());
            if (url.origin !== baseURL) return;
            const reason = request.failure()?.errorText;
            (reason === 'net::ERR_ABORTED' ? cancelled : errors).push([url.pathname, reason]);
        });
        page.on('response', response => {
            if (response.status() >= 400) errors.push([new URL(response.url()).pathname, response.status()]);
        });
        await page.addInitScript(theme => localStorage.setItem('dtc-ems-theme', theme), colorScheme);
        await use(page);
        await info.attach('diagnostics', {
            contentType: 'application/json',
            body: JSON.stringify({ errors, cancelled, blocked }, null, 2),
        });
        expect(errors).toEqual([]);
    },
});

async function signIn(page, email, password = process.env.BROWSER_PASSWORD) {
    await page.goto('/login');
    await page.locator('#modal_email').fill(email);
    await page.locator('#modal_password').fill(password);
    await Promise.all([
        page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
        page.locator('#dtcSignInForm button[type=submit]').click(),
    ]);
}

module.exports = { test, expect, signIn };
