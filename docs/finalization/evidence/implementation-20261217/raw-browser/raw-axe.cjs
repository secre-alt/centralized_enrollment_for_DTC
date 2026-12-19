// Audit-only harness. Operational mode permits GET/HEAD only; mutations use isolated fixtures.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, firefox } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const synthetic = process.argv.includes('--synthetic') || process.env.BROWSER_JOURNEY === 'roles';
const base = synthetic ? process.env.BROWSER_BASE_URL : 'http://127.0.0.1:8000';
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
if (synthetic) {
    assert.equal(process.env.APP_ENV, 'testing');
    assert.equal(process.env.DB_DATABASE, 'dtc_testing');
}
const out = synthetic ? process.env.BROWSER_OUTPUT : path.resolve(process.env.BROWSER_AUDIT_OUTPUT || 'docs/finalization/evidence/browser-live-public');
fs.mkdirSync(out, { recursive: true });
const widths = [320, 1366]; // Supplemental full exports at the original axe widths; all six widths are qualified separately.
const publicPages = ['/', '/login', '/apply', '/apply/status', '/request-activation', '/forgot-password', '/apply/examination', '/help'];
const rolePages = {
    admin: ['/admin/dashboard','/admin/users','/admin/programs','/admin/timetables','/admin/timetables/create','/admin/timetables/manage-resources','/admin/reports/enrollment','/reports/payments','/admin/transactions','/admin/settings','/admin/settings/general','/admin/settings/academic','/admin/settings/payment','/admin/settings/notifications','/admin/settings/security','/admin/settings/backup','/admin/settings/audit-logs','/staff/entrance-examinations','/profile','/help'],
    registrar: ['/registrar/dashboard','/registrar/applications','/registrar/enrollments','/registrar/documents','/registrar/appointments','/registrar/appointments/slots','/registrar/appointments/schedule','/registrar/appointments/services','/registrar/claiming-appointments','/registrar/students','/registrar/students/create','/registrar/imports','/registrar/transactions','/staff/entrance-examinations','/profile','/help'],
    cashier: ['/cashier/dashboard','/cashier/payments','/cashier/document-payments','/cashier/transactions','/reports/payments','/profile','/help'],
    student: ['/portal/dashboard','/portal/enrollment','/portal/enrollment/create','/portal/advising','/portal/appointments','/portal/appointments/create','/portal/claiming-appointments','/portal/documents','/portal/documents/create','/portal/transactions','/portal/profile','/notifications','/help'],
    alumni: ['/portal/dashboard','/portal/appointments','/portal/appointments/create','/portal/claiming-appointments','/portal/documents','/portal/documents/create','/portal/transactions','/portal/profile','/help'],
    new_applicant: ['/portal/dashboard','/portal/application','/portal/enrollment','/portal/enrollment/create','/portal/profile','/help'],
};
const records = [], boundaries = [], interactions = [], failures = [];
const engine = process.env.BROWSER_ENGINE || 'edge';
const save = () => fs.writeFileSync(path.join(out, 'audit-results.json'), JSON.stringify({ synthetic, base, engine, browserVersion, records, boundaries, interactions, failures }, null, 2));
let browserVersion;
function safeUrl(url) { const u = new URL(url); return u.origin + u.pathname; }
async function scan(page, role, url) {
    const errors = [], resources = [];
    const onError = error => errors.push(error.message.slice(0, 300));
    const onFailure = request => resources.push({url: safeUrl(request.url()), error: request.failure()?.errorText});
    page.on('pageerror', onError); page.on('requestfailed', onFailure);
    let response;
    try {
        if (synthetic && url === '/admin/reports/enrollment') {
            const download = await page.request.get(base + url);
            const body = await download.body();
            assert.equal(download.status(), 200);
            assert.match(download.headers()['content-type'], /application\/pdf/);
            assert.equal(body.subarray(0, 5).toString(), '%PDF-');
            fs.writeFileSync(path.join(out, 'enrollment-report.pdf'), body);
            interactions.push({role, url, type:'expected-pdf-download', status:download.status(), bytes:body.length});
            save(); return;
        }
        const start = Date.now();
        response = await page.goto(base + url, { waitUntil: 'load', timeout: 45000 });
        await page.locator('.dtc-skeleton-preloader').waitFor({ state: 'hidden', timeout: 20000 }).catch(() => {});
        const loadMs = Date.now() - start;
        const resolvedPath = new URL(page.url()).pathname;
        const slug = role + '-' + (url === '/' ? 'home' : url.replace(/[^a-z0-9]/gi, '_'));
        for (const theme of ['light', 'dark']) {
            await page.evaluate(theme => {
                localStorage.setItem('dtc-ems-theme', theme);
                if (typeof applyDtcTheme === 'function') applyDtcTheme(theme);
                document.documentElement.classList.toggle('dtc-dark', theme === 'dark');
                document.body.classList.toggle('dtc-dark', theme === 'dark');
                document.body.classList.toggle('dark-mode', theme === 'dark');
            }, theme);
            for (const width of widths) {
                await page.setViewportSize({ width, height: 900 });
                await page.waitForTimeout(70);
                const layout = await page.evaluate(() => {
                    const main = document.querySelector('main, .content-wrapper');
                    const last = [...document.querySelectorAll('main button,main input,main a,.content-wrapper button,.content-wrapper input,.content-wrapper a')].filter(e => e.getClientRects().length).at(-1);
                    return { title: document.title, viewport: innerWidth, documentWidth: document.documentElement.scrollWidth,
                        themeApplied: document.documentElement.classList.contains('dtc-dark'),
                        main: main ? {left: main.getBoundingClientRect().left, right: main.getBoundingClientRect().right} : null,
                        missingImages: [...document.images].filter(e => !e.complete || !e.naturalWidth).map(e => e.getAttribute('src')),
                        lastControl: last?.outerHTML.slice(0, 250), navigation: performance.getEntriesByType('navigation').map(n => ({ttfbMs: n.responseStart - n.requestStart, domContentLoadedMs: n.domContentLoadedEventEnd, loadMs: n.loadEventEnd, transferSize: n.transferSize})),
                    };
                });
                const record = {role, url, resolvedPath, status: response.status(), theme, width, loadMs, ...layout, errors: [...errors], failedRequests: [...resources]};
                // All widths get geometry/screenshots; axe at the narrowest and desktop widths.
                if (width === 320 || width === 1366) {
                    try {
                        const axe = await new AxeBuilder({page}).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
                        fs.writeFileSync(path.join(out, `${slug}-${theme}-${width}-axe.json`), JSON.stringify(axe, null, 2));
                        record.axe = {violations: axe.violations.map(v => ({id:v.id,impact:v.impact,help:v.help,helpUrl:v.helpUrl,tags:v.tags,nodes:v.nodes.map(n=>({target:n.target,html:n.html,failureSummary:n.failureSummary}))})), incomplete: axe.incomplete.map(v=>({id:v.id,nodes:v.nodes.length}))};
                    } catch (e) { record.axeError = e.message; }
                }
                await page.screenshot({path:path.join(out, `${slug}-${theme}-${width}.png`), fullPage:true, timeout:30000});
                records.push(record); save();
            }
        }
        await page.setViewportSize({width:375,height:900});
        await page.evaluate(()=>scrollTo(0,document.documentElement.scrollHeight));
        const final = page.locator('main button:visible:not(:disabled):not(.sr-only),main a:visible:not(.sr-only),.content-wrapper button:visible:not(:disabled):not(.sr-only),.content-wrapper a:visible:not(.sr-only)').last();
        if (await final.count()) {
            try { await final.scrollIntoViewIfNeeded(); await final.click({trial:true,timeout:3000}); interactions.push({role,url,type:'last-control-pointer-clearance',result:'pass'}); }
            catch (e) { interactions.push({role,url,type:'last-control-pointer-clearance',result:'fail',message:e.message.slice(0,250)}); }
        }
        await page.evaluate(()=>{document.activeElement?.blur();scrollTo(0,0);});
        const focus = [];
        for (let i=0;i<8;i++) { await page.keyboard.press('Tab'); focus.push(await page.evaluate(()=>({tag:document.activeElement.tagName,name:document.activeElement.getAttribute('aria-label')||document.activeElement.textContent.trim().slice(0,70),outline:getComputedStyle(document.activeElement).outlineStyle}))); }
        interactions.push({role,url,type:'initial-keyboard-traversal',focus});
        console.log(JSON.stringify({role,url,status:response.status(),resolvedPath,cases:widths.length*2,loadMs}));
    } catch (e) { failures.push({role,url,message:e.message.slice(0,500)}); save(); console.log(JSON.stringify({role,url,error:e.message.slice(0,200)})); }
    finally { page.off('pageerror', onError); page.off('requestfailed', onFailure); }
}
(async()=>{
    const browser = engine === 'firefox' ? await firefox.launch({headless:true})
        : await chromium.launch({channel:process.env.BROWSER_CHANNEL || 'msedge',headless:true});
    browserVersion = browser.version();
    try {
        if (!synthetic) {
            const context = await browser.newContext({reducedMotion:'reduce'});
            await context.route('**/*', route => ['GET','HEAD'].includes(route.request().method()) ? route.continue() : route.abort());
            const page = await context.newPage();
            for (const url of publicPages) await scan(page, 'public', url);
            for (const url of ['/admin/users','/registrar/enrollments','/cashier/payments','/portal/transactions','/.env','/storage/app/backups/']) {
                const r = await context.request.get(base+url,{maxRedirects:0});
                boundaries.push({role:'guest',url,status:r.status(),location:r.headers().location,headers:{'cache-control':r.headers()['cache-control'],'x-content-type-options':r.headers()['x-content-type-options'],'content-security-policy':r.headers()['content-security-policy'],'referrer-policy':r.headers()['referrer-policy']}});
            }
            await context.close();
        } else for (const [role, urls] of Object.entries(rolePages)) {
            const context = await browser.newContext({reducedMotion:'reduce'});
            const page = await context.newPage();
            await page.goto(base+'/login',{waitUntil:'load'});
            await page.locator('input[name=email]:visible').fill(`browser-${role}@example.test`);
            await page.locator('input[name=password]:visible').fill(process.env.BROWSER_PASSWORD);
            await Promise.all([page.waitForNavigation({waitUntil:'load'}),page.locator('form:has(input[name=password]) button[type=submit]').click()]);
            assert.notEqual(new URL(page.url()).pathname,'/login',role+' login');
            for (const url of urls) await scan(page,role,url);
            for (const url of ['/admin/users','/registrar/enrollments','/cashier/payments','/portal/transactions']) {
                const r=await context.request.get(base+url,{maxRedirects:0}); boundaries.push({role,url,status:r.status()});
            }
            await context.setOffline(true);
            let blocked=false;try{await page.goto(base+'/help',{timeout:5000});}catch{blocked=true;}
            interactions.push({role,type:'offline-navigation',networkBlocked:blocked});
            await context.setOffline(false);
            const recovered=await page.goto(base+'/help',{waitUntil:'load'});
            interactions.push({role,type:'network-recovery',status:recovered.status()});
            await context.close(); save();
        }
    } finally { save(); await browser.close(); }
    console.log(JSON.stringify({out,records:records.length,failures:failures.length}));
    assert.equal(records.length, 280);
    assert.equal(records.filter(r => r.axeError).length, 0);
    assert.equal(fs.readdirSync(out).filter(n => n.endsWith('-axe.json')).length, 280);
    if(failures.length) process.exitCode=1;
})().catch(e=>{failures.push({fatal:e.message});save();console.error(e);process.exitCode=1;});
