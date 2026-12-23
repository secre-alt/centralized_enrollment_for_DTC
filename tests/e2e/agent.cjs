const assert = require('node:assert/strict');
const session = require('../../storage/framework/testing/playwright-session.json');
assert.match(session.baseURL, /^http:\/\/127\.0\.0\.1:\d+$/);
assert.ok(Number.isInteger(session.pid) && session.pid > 0);
process.kill(session.pid, 0);
Object.assign(process.env, {
    APP_ENV: 'testing', DB_DATABASE: 'dtc_testing', MAIL_MAILER: 'array',
    BROWSER_JOURNEY: 'playwright', BROWSER_BASE_URL: session.baseURL, BROWSER_PASSWORD: session.password,
});
process.argv = [process.execPath, require.resolve('../../node_modules/playwright/cli.js'), 'run-test-mcp-server'];
require(process.argv[1]);
