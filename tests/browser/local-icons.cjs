const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');

const root = path.resolve(__dirname, '../..');
const asset = 'vendor/lucide/lucide.min.js';

(async () => {
    let loaders = 0;
    for (const file of fs.readdirSync(path.join(root, 'resources/views'), { recursive: true })) {
        if (!file.endsWith('.blade.php')) continue;
        const source = fs.readFileSync(path.join(root, 'resources/views', file), 'utf8');
        assert.doesNotMatch(source, /https?:[^\s"']*(?:lucide|fontawesome|font-awesome)/i, file);
        if (source.includes(`asset('${asset}')`)) loaders++;
    }
    assert.equal(loaders, 7, 'All shared and authentication icon loaders use the local asset');

    const browser = await chromium.launch({
        executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        headless: true,
    });
    try {
        const context = await browser.newContext({ offline: true });
        const page = await context.newPage();
        await page.setContent('<i data-lucide="menu"></i><i data-lucide="circle-check"></i><i data-lucide="alert-circle"></i>');
        await page.addScriptTag({ path: path.join(root, 'public', asset) });
        await page.evaluate(() => lucide.createIcons());
        assert.equal(await page.locator('svg.lucide').count(), 3);
        await page.evaluate(() => {
            const icon = document.createElement('i');
            icon.setAttribute('data-lucide', 'eye-off');
            document.body.appendChild(icon);
            lucide.createIcons({ nodes: [icon] });
        });
        assert.equal(await page.locator('svg.lucide').count(), 4);
        assert.equal(await page.locator('i[data-lucide]').count(), 0);
        console.log('PASS: seven local loaders; initial and dynamic icons render offline.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
