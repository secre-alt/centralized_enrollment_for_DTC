const fs = require('node:fs');
const assert = require('node:assert/strict');
const { spawnSync } = require('node:child_process');

const output = 'storage/framework/testing/qa';
assert(!fs.existsSync('bootstrap/cache/config.php'), 'Refusing cached Laravel configuration');
assert(!fs.existsSync('storage/framework/testing/playwright-session.json'), 'Close the agent session first');
const xml = fs.readFileSync('phpunit.xml', 'utf8');
for (const [key, value] of Object.entries({
    APP_ENV: 'testing', DB_CONNECTION: 'mysql', DB_HOST: '127.0.0.1', DB_DATABASE: 'dtc_testing', DATABASE_URL: '',
})) assert(xml.includes('name="' + key + '" value="' + value + '" force="true"'), 'Unsafe ' + key);
Object.assign(process.env, { APP_ENV: 'testing', MAIL_MAILER: 'array', QUEUE_CONNECTION: 'sync', DTC_AGENT_SESSION: '0' });
fs.mkdirSync('storage/framework/testing', { recursive: true });
if (fs.existsSync(output)) fs.renameSync(output, output + '-' + Date.now());
fs.mkdirSync(output);
function run(command, args) {
    console.log(command, ...args);
    const result = spawnSync(command, args, { stdio: 'inherit', windowsHide: true });
    if (result.error) throw result.error;
    if (result.status !== 0) process.exitCode = 1;
}
run(process.execPath, ['--test', '--test-reporter=junit', '--test-reporter-destination=' + output + '/js.xml',
    'tests/js/*.test.*', 'tests/JavaScript/*.test.*']);
for (const [name, args] of [
    ['php', []],
    ['e2e', ['tests/browser/AdmissionEnrollmentBrowserTest.php', '--filter', 'playwright']],
    ['browser', ['tests/browser', '--exclude-filter', 'playwright']],
]) {
    run('php', ['vendor/phpunit/phpunit/phpunit', '--no-coverage', '--log-junit', output + '/' + name + '.xml', ...args]);
}
run('php', ['tests/e2e/report.php']);
