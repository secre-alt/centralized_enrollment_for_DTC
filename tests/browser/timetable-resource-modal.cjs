const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('assert');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        const page = await browser.newPage({ viewport: { width: 375, height: 800 } });
        await page.setContent('<button id="edit" data-toggle="modal" data-target="#resource">Edit</button><div class="modal fade" id="resource" tabindex="-1" role="dialog" aria-labelledby="resource-title" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 id="resource-title">Edit room</h5><button class="close" data-dismiss="modal" aria-label="Close">×</button></div><div class="modal-body"><form><label>Room name<input value="C1"></label><button type="submit">Save</button></form></div></div></div></div>');
        await page.addStyleTag({ content: fs.readFileSync('public/vendor/adminlte/dist/css/adminlte.min.css', 'utf8') });
        await page.addScriptTag({ content: fs.readFileSync('public/vendor/jquery/jquery.min.js', 'utf8') });
        await page.addScriptTag({ content: fs.readFileSync('public/vendor/bootstrap/js/bootstrap.bundle.min.js', 'utf8') });
        await page.locator('#edit').click();
        await page.locator('#resource.show').waitFor();
        await page.waitForFunction(() => document.activeElement === document.getElementById('resource'));
        assert.equal(await page.locator('#resource').getAttribute('aria-modal'), 'true');
        await page.keyboard.press('Escape');
        await page.locator('#resource').waitFor({ state: 'hidden' });
        await page.waitForFunction(() => document.activeElement === document.getElementById('edit'));
        assert.equal(await page.locator('#edit').evaluate(el => el === document.activeElement), true);
        console.log('PASS: resource modal opens, closes with Escape and restores focus');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
