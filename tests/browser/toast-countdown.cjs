const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const root = path.resolve(__dirname, '../..');

(async () => {
    const browser = await chromium.launch(process.env.EDGE_BINARY
        ? { executablePath: process.env.EDGE_BINARY, headless: true }
        : { channel: 'msedge', headless: true });
    try {
        const page = await browser.newPage();
        const css = ['dtc-theme.css', 'confirmation-dialogs.css'].map(file =>
            fs.readFileSync(path.join(root, 'public/css', file), 'utf8').replace(/^@import.*$/gm, '')).join('\n');
        const confirmation = fs.readFileSync(path.join(root, 'resources/views/components/dtc/confirm-modal.blade.php'), 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
        await page.setContent('<!doctype html><style>' + css + '</style><body><button id="background-action">Continue</button>' + confirmation + '</body>');
        assert.equal(await page.locator('#dtcConfirmModal').isVisible(), false, 'Hidden confirmation must not cover public pages without Bootstrap CSS');
        await page.locator('#background-action').click();
        await page.addScriptTag({ path: path.join(root, 'public/js/dtc-feedback.js') });
        for (const width of [390, 1440]) {
            await page.setViewportSize({ width, height: 900 });
            for (const dark of [false, true]) {
                await page.evaluate(dark => {
                    document.body.classList.toggle('dtc-dark', dark);
                    document.querySelector('#dtc-toast-container')?.remove();
                    window.dtcToast.show({ message: 'A longer notification that can wrap onto another line.', duration: 60000 });
                }, dark);
                const progress = page.locator('.dtc-toast-progress-path');
                const states = await progress.evaluate(rect => {
                    const animation = rect.getAnimations()[0];
                    animation.pause();
                    const offsets = [0, 30000, 60000].map(time => {
                        animation.currentTime = time;
                        return parseFloat(getComputedStyle(rect).strokeDashoffset);
                    });
                    const toast = rect.closest('.dtc-toast').getBoundingClientRect();
                    const border = rect.getBoundingClientRect();
                    return { offsets, duration: animation.effect.getTiming().duration,
                        widthDifference: Math.abs(toast.width - border.width),
                        heightDifference: Math.abs(toast.height - border.height) };
                });
                assert.deepEqual(states.offsets, [0, 50, 100]);
                assert.equal(states.duration, 60000);
                assert(states.widthDifference < 3 && states.heightDifference < 3);
                await page.locator('.dtc-toast-close').click();
                await page.waitForFunction(() => !document.querySelector('.dtc-toast'));
            }
        }
        await page.evaluate(() => window.dtcToast.show({ message: 'Timed update', duration: 700 }));
        await page.waitForFunction(() => !document.querySelector('.dtc-toast'));
        await page.evaluate(() => window.dtcToast.show({ message: 'Manual dismissal', duration: 0 }));
        assert.equal(await page.locator('.dtc-toast-progress').count(), 0);
        await page.locator('.dtc-toast-close').click();
        await page.waitForFunction(() => !document.querySelector('.dtc-toast'));
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.evaluate(() => window.dtcToast.show({ message: 'Reduced motion', duration: 700 }));
        assert.equal(await page.locator('.dtc-toast-progress').evaluate(node => getComputedStyle(node).display), 'none');
        await page.waitForFunction(() => !document.querySelector('.dtc-toast'));
        console.log('PASS: perimeter countdown, responsive themes, timed/manual dismissal and reduced motion.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
