const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { chromium } = require('@playwright/test');
(async () => {
    const browser = await chromium.launch({ channel: 'msedge', headless: true });
    try {
        const version = browser.version();
        assert.match(version, /^\d+\./);
        const result = { browser: 'Microsoft Edge', engine: 'Chromium', version, mode: 'headless', platform: process.platform };
        fs.writeFileSync(path.join(__dirname, 'browser-runtime.json'), JSON.stringify(result, null, 2) + '\n');
        console.log(JSON.stringify(result));
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
