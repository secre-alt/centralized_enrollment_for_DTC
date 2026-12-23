const { defineConfig } = require('@playwright/test');

const output = 'storage/framework/testing/qa';
module.exports = defineConfig({
    testDir: 'tests/e2e',
    workers: 1,
    forbidOnly: true,
    retries: 0,
    timeout: 180000,
    outputDir: output + '/results',
    reporter: [
        ['line'],
        ['html', { outputFolder: output + '/html', open: 'never' }],
        ['json', { outputFile: output + '/playwright.json' }],
    ],
    use: {
        baseURL: process.env.BROWSER_BASE_URL,
        channel: process.env.BROWSER_CHANNEL || (process.platform === 'win32' ? 'msedge' : 'chromium'),
        reducedMotion: 'reduce',
        serviceWorkers: 'block',
        trace: 'on',
        screenshot: 'on',
        actionTimeout: 15000,
        navigationTimeout: 45000,
    },
    projects: ['desktop', 'mobile'].flatMap(device => ['light', 'dark'].map(colorScheme => ({
        name: device + '-' + colorScheme,
        use: {
            colorScheme,
            viewport: device === 'mobile' ? { width: 390, height: 844 } : { width: 1366, height: 900 },
            isMobile: device === 'mobile',
            hasTouch: device === 'mobile',
        },
    }))),
});
