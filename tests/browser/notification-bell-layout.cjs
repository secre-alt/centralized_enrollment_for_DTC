// Current bell markup/styles in a rendered portal shell; no authenticated requests.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('@playwright/test');
const root = path.resolve(__dirname, '../..');
const directory = path.join(root, 'storage/framework/testing');
const shell = fs.readFileSync(path.join(directory, 'registrar-slots-add-errors.html'), 'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi, '');
const source = fs.readFileSync(path.join(root, 'resources/views/partials/navbar.blade.php'), 'utf8');
const bell = source.match(/<a href="#" class="nav-link dropdown-toggle navbar-icon-link"[\s\S]*?<\/a>/)[0]
    .replace(/\{\{ __\('ui.notifications.title'\) \}\}/g, 'Notifications')
    .replace(/@if\(\$unread > 0\)[\s\S]*?@endif/, '<span id="notif-badge" class="navbar-notification-badge" hidden></span>');

(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless: true });
    try {
        for (const width of [320, 768, 1440]) for (const dark of [false, true]) {
            const page = await browser.newPage({ viewport: { width, height: 900 }, reducedMotion: 'reduce' });
            await page.route('**/*', route => {
                const url = new URL(route.request().url());
                const asset = path.resolve(root, 'public', '.' + decodeURIComponent(url.pathname));
                return url.hostname === 'localhost' && asset.startsWith(path.join(root, 'public') + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()
                    ? route.fulfill({ path: asset }) : route.abort();
            });
            await page.setContent(shell, { waitUntil: 'load' });
            await page.evaluate(({ bell, dark, width }) => {
                document.querySelector('.preloader')?.remove();
                document.documentElement.classList.add('dtc-pwa-ready');
                document.body.classList.toggle('dtc-dark', dark);
                document.body.classList.toggle('sidebar-collapse', width < 992);
                document.body.classList.remove('sidebar-open');
                document.getElementById('notifBell').outerHTML = bell;
            }, { bell, dark, width });
            await page.addScriptTag({ path: path.join(root, 'public/vendor/lucide/lucide.min.js') });
            await page.evaluate(() => lucide.createIcons());
            const trigger = page.locator('#notifBell');
            for (const count of [0, 1, 9, 10, 99, 100]) {
                await page.evaluate(count => {
                    const badge = document.getElementById('notif-badge');
                    badge.textContent = count > 99 ? '99+' : String(count);
                    badge.hidden = !count;
                    const sidebar = document.querySelector('[data-sidebar-unread]');
                    sidebar.textContent = badge.textContent;
                    sidebar.hidden = badge.hidden;
                }, count);
                assert.equal(await page.locator('#notif-badge').isVisible(), count > 0);
                for (const state of ['idle', 'hover', 'focus', 'open']) {
                    await page.mouse.move(0, 850);
                    await trigger.evaluate(element => { element.blur(); element.setAttribute('aria-expanded', 'false'); });
                    if (state === 'hover') await trigger.hover();
                    if (state === 'focus') await trigger.focus();
                    if (state === 'open') await trigger.evaluate(element => element.setAttribute('aria-expanded', 'true'));
                    await page.waitForFunction(() => {
                        const bell = document.getElementById('notifBell');
                        return getComputedStyle(bell.querySelector('svg')).color === getComputedStyle(bell).color;
                    });
                    const result = await trigger.evaluate((element, count) => {
                        const badge = element.querySelector('#notif-badge');
                        const icon = element.querySelector('svg');
                        const box = element.getBoundingClientRect(), badgeBox = badge.getBoundingClientRect(), iconBox = icon.getBoundingClientRect();
                        return {
                            count: badge.textContent, position: getComputedStyle(badge).position,
                            color: getComputedStyle(element).color, badgeColor: getComputedStyle(badge).color,
                            iconColor: getComputedStyle(icon).color, iconClass: icon.getAttribute('class'), background: getComputedStyle(badge).backgroundColor,
                            border: getComputedStyle(badge).borderWidth,
                            inside: !count || (badgeBox.left >= box.left && badgeBox.right <= box.right && badgeBox.top >= box.top && badgeBox.bottom <= box.bottom),
                            target: box.height === 44 && box.width === 44,
                            badgeWidth: badgeBox.width, badgeHeight: badgeBox.height,
                            overflow: document.documentElement.scrollWidth > innerWidth + 1,
                            primary: getComputedStyle(document.body).getPropertyValue('--dtc-on-primary-soft').trim(),
                        };
                    }, count);
                    assert.equal(result.position, 'absolute');
                    assert.equal(result.badgeColor, 'rgb(255, 255, 255)');
                    assert.equal(result.iconColor, result.color, `${width}/${dark}/${count}/${state}: ${JSON.stringify(result)}`);
                    assert.equal(result.background, 'rgb(153, 27, 27)');
                    assert.equal(result.border, '2px');
                    if (count) {
                        assert.ok(count < 10 ? result.badgeWidth === result.badgeHeight : result.badgeWidth > result.badgeHeight, JSON.stringify(result));
                    }
                    if (state !== 'idle') {
                        const rgb = [1, 3, 5].map(start => parseInt(result.primary.slice(start, start + 2), 16));
                        assert.equal(result.color, `rgb(${rgb.join(', ')})`, 'Highlight uses the shared accessible DTC color');
                    }
                    assert.ok(result.inside && result.target && !result.overflow, `${width}/${dark}/${count}/${state}: ${JSON.stringify(result)}`);
                    if (count === 100) assert.equal(result.count, '99+');
                }
                const sidebar = await page.locator('[data-sidebar-unread]').evaluate(element => {
                    const box = element.getBoundingClientRect();
                    return { width: box.width, height: box.height, hidden: getComputedStyle(element).display === 'none', fits: element.scrollWidth <= element.clientWidth };
                });
                assert.equal(sidebar.hidden, !count);
                if (count) assert.ok(sidebar.fits && (count < 10 ? sidebar.width === sidebar.height : sidebar.width > sidebar.height), JSON.stringify(sidebar));
            }
            await trigger.hover();
            await page.locator('.main-header').screenshot({ path: path.join(directory, `notification-bell-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.evaluate(() => document.body.classList.add('sidebar-open'));
            await page.locator('.main-sidebar').screenshot({ path: path.join(directory, `notification-sidebar-${width}-${dark ? 'dark' : 'light'}.png`) });
            await page.close();
        }
        console.log('PASS: flexible navbar/sidebar badges at three widths, two themes, 0/1/9/10/99/99+, idle/hover/focus/open states, hit targets and page overflow.');
    } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
