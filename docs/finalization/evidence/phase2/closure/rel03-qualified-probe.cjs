const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const crypto = require('node:crypto');
const {chromium, expect} = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
assert.equal(process.env.APP_ENV, 'testing');
assert.equal(process.env.DB_DATABASE, 'dtc_testing');
const base = process.env.BROWSER_BASE_URL, output = process.env.BROWSER_OUTPUT;
assert.match(base, /^http:\/\/127\.0\.0\.1:\d+$/);
const mode = process.env.CLOSURE_MODE;
const evidence = {mode, scenarios:[], network:[], console:[], scans:[]};
let browser;
function save() { fs.writeFileSync(path.join(output,'probe-results.json'), JSON.stringify(evidence,null,2)); }
(async () => {
    browser = await chromium.launch({channel:process.env.BROWSER_CHANNEL || 'msedge',headless:true,args:['--disable-gpu','--in-process-gpu']});
    evidence.browser = browser.version();
    const context = await browser.newContext({reducedMotion:'reduce'});
    const page = await context.newPage();
    page.setDefaultTimeout(30000); page.setDefaultNavigationTimeout(90000);
    page.on('console', msg => { if (msg.type() === 'error') { evidence.console.push({type:msg.type(),text:msg.text().replace(/https?:\/\/[^\s]+/g,'[URL]')}); save(); } });
    page.on('requestfailed', request => { evidence.network.push({event:'failed',path:new URL(request.url()).pathname,error:request.failure()?.errorText}); save(); });
    page.on('response', response => { if (new URL(response.url()).pathname.includes('notifications/poll')) { evidence.network.push({event:'browser-poll',status:response.status(),time:Date.now()}); save(); } });
    const login = await page.goto(base+'/login',{waitUntil:'domcontentloaded'});
    assert.equal(login.status(),200);
    await page.locator('input[name="email"]:visible').fill(process.env.BROWSER_REGISTRAR_EMAIL);
    await page.locator('input[name="password"]:visible').fill(process.env.BROWSER_PASSWORD);
    await page.locator('input[name="email"]:visible').evaluate(input => {
        const remember = input.form.querySelector('[name="remember"]');
        if (!remember) throw new Error('The login fixture needs its existing remember control.');
        remember.checked = true;
    });
    await Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded'}),page.locator('form:has(input[name="password"]) button[type="submit"]').click()]);
    async function index() {
        const r = await page.goto(base+'/staff/entrance-examinations',{waitUntil:'domcontentloaded'});
        assert.equal(r.status(),200);
        await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden();
        return r;
    }
    await index();
    // Verify the unmodified navbar polling script actually completes a request.
    await expect.poll(() => evidence.network.filter(r=>r.event==='browser-poll'&&r.status===200).length,{timeout:30000}).toBeGreaterThan(0);
    if (mode === 'axe') {
        await page.locator('.exam-session-editor > summary').click();
        for (const theme of ['light','dark']) for (const width of [320,375,430,768,1366,1920]) {
            await page.setViewportSize({width,height:900});
            await page.evaluate(async theme => {
                localStorage.setItem('dtc-ems-theme',theme);
                document.documentElement.classList.toggle('dtc-dark',theme==='dark');
                document.body.classList.toggle('dtc-dark',theme==='dark');
                document.body.classList.toggle('dark-mode',theme==='dark');
                await document.fonts.ready;
                await new Promise(requestAnimationFrame);
                await new Promise(requestAnimationFrame);
            },theme);
            const tags = ['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa'];
            const result = await new AxeBuilder({page}).withTags(tags).analyze();
            const name = `axe-${theme}-${width}`;
            fs.writeFileSync(path.join(output,name+'.json'),JSON.stringify({route:'/staff/entrance-examinations',role:'Registrar',theme,viewport:{width,height:900},tags,result},null,2));
            evidence.scans.push({name,theme,width,violations:result.violations.map(v=>({id:v.id,impact:v.impact,nodes:v.nodes.length})),incomplete:result.incomplete.map(v=>({id:v.id,nodes:v.nodes.length})),passes:result.passes.length});
            save();
            await page.screenshot({path:path.join(output,name+'.png'),fullPage:true});
        }
        assert.equal(evidence.scans.length,12);
        console.log('PASS: 12 complete raw axe exports; findings are recorded, not waived.');
        return;
    }
    async function post(label, action, data, polls=0, concurrent=false) {
        const tag = label.toLowerCase().replace(/[^a-z0-9-]/g,'-');
        await page.setExtraHTTPHeaders({'X-Closure-Tag':tag+'-navigation'});
        const token = await page.locator('meta[name="csrf-token"]').getAttribute('content');
        const ordering = [];
        let heldPoll;
        if (concurrent) {
            heldPoll = context.request.get(process.env.BROWSER_SECOND_URL+'/notifications/poll',{
                headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Closure-Tag':tag+'-held','X-Closure-Hold':tag}});
            await expect.poll(()=>fs.existsSync(path.join(output,tag+'.ready')),{timeout:15000}).toBe(true);
            ordering.push('poll-session-read-barrier');
        }
        let postStatus;
        const intercept = async route => {
            ordering.push('post-start');
            const response = await route.fetch({headers:{...route.request().headers(),'X-Closure-Tag':tag+'-post'},maxRedirects:0});
            postStatus = response.status();
            ordering.push('post-complete-'+postStatus);
            assert.equal(postStatus,302);
            assert.equal(new URL(response.headers().location,base).origin,base);
            if (concurrent) {
                fs.writeFileSync(path.join(output,tag+'.release'),'release');
                assert.equal((await heldPoll).status(),200);
                ordering.push('held-poll-complete');
            }
            for (let n=0;n<polls;n++) {
                const r = await context.request.get(base+'/notifications/poll',{headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Closure-Tag':tag+'-poll-'+n},maxRedirects:0});
                assert.equal(r.status(),200); assert.ok(Array.isArray((await r.json()).notifications));
                ordering.push('poll-complete-'+n);
            }
            await route.fulfill({response});
        };
        await page.route(base+action,intercept);
        const navigationPromise = page.waitForNavigation({waitUntil:'domcontentloaded'});
        await page.evaluate(({action,data}) => {
            const form = document.createElement('form'); form.method='POST'; form.action=action;
            for (const [name,value] of Object.entries(data)) { const input=document.createElement('input');input.type='hidden';input.name=name;input.value=value;form.append(input); }
            document.body.append(form);form.requestSubmit();
        },{action:base+action,data:{...data,_token:token}});
        const navigation = await navigationPromise;
        await page.unroute(base+action,intercept);
        ordering.push('redirect-get-complete-'+navigation.status());
        assert.equal(navigation.status(),200);
        const html = await navigation.text();
        const result = {label,ordering,postStatus,getStatus:navigation.status(),successInServerHtml:html.includes('Examination session saved.')||html.includes('Examination result action recorded.'),errorsInServerHtml:html.includes('data-exam-errors'),oldRoomRetained:html.includes('Closure invalid room'),languageFeedback:html.includes('Language preference saved'),errorText:await page.locator('[data-exam-errors]').allTextContents()};
        evidence.scenarios.push(result); save();
        await page.screenshot({path:path.join(output,tag+'.png'),fullPage:true});
        return result;
    }
    function sessionData(label, invalid=false) { return {school_year:'2026-2027',semester:'2',program_id:process.env.BROWSER_PROGRAM_ID,date:invalid?'2000-01-01':process.env.BROWSER_EXAM_NEW_DATE,start_time:'13:00',end_time:'14:00',venue:invalid?'Closure invalid room':label,capacity:'25',status:'published',operation_key:crypto.randomUUID(),form_context:'session'}; }
    const control = await post('save-control','/staff/entrance-examinations/sessions',sessionData('Closure control'));
    assert.equal(control.successInServerHtml,true);
    const interleaved = await post('save-interleaved','/staff/entrance-examinations/sessions',sessionData('Closure interleaved'),1);
    assert.equal(interleaved.successInServerHtml,true);
    const multiple = await post('save-three-polls','/staff/entrance-examinations/sessions',sessionData('Closure three polls'),3);
    assert.equal(multiple.successInServerHtml,true);
    const concurrent = await post('save-concurrent','/staff/entrance-examinations/sessions',sessionData('Closure concurrent'),0,true);
    assert.equal(concurrent.successInServerHtml,true);
    const cdp = await context.newCDPSession(page);
    await cdp.send('Network.enable');
    await cdp.send('Network.emulateNetworkConditions',{offline:false,latency:750,downloadThroughput:128*1024,uploadThroughput:64*1024});
    const slow = await post('save-slow-network','/staff/entrance-examinations/sessions',sessionData('Closure slow'),1);
    assert.equal(slow.successInServerHtml,true);
    await cdp.send('Network.emulateNetworkConditions',{offline:false,latency:0,downloadThroughput:-1,uploadThroughput:-1});
    const invalidControl = await post('validation-control','/staff/entrance-examinations/sessions',sessionData('invalid',true));
    assert.equal(invalidControl.errorsInServerHtml,true); assert.equal(invalidControl.oldRoomRetained,true);
    const invalidPoll = await post('validation-interleaved','/staff/entrance-examinations/sessions',sessionData('invalid',true),1);
    assert.equal(invalidPoll.errorsInServerHtml,true); assert.equal(invalidPoll.oldRoomRetained,true);
    const resultId = process.env.BROWSER_RESULT_ID;
    async function resultData(outcome) {
        await index();
        const form = page.locator('#exam-result-'+resultId);
        return {version:await form.locator('[name="version"]').inputValue(),operation_key:crypto.randomUUID(),outcome,reason:'Synthetic official evidence',form_context:'result-'+resultId};
    }
    const passed = await post('result-passed-control',`/staff/entrance-examinations/results/${resultId}/record`,await resultData('passed'));
    assert.equal(passed.successInServerHtml,true);
    const failed = await post('result-failed-interleaved',`/staff/entrance-examinations/results/${resultId}/record`,await resultData('failed'),1);
    assert.equal(failed.successInServerHtml,true);
    const stale = {...await resultData('passed'),version:'999'};
    const rejectedControl = await post('result-stale-control',`/staff/entrance-examinations/results/${resultId}/record`,stale);
    assert.equal(rejectedControl.errorsInServerHtml,true);
    const rejected = await post('result-stale-interleaved',`/staff/entrance-examinations/results/${resultId}/record`,stale,1);
    assert.equal(rejected.errorsInServerHtml,true);
    const blank = {...await resultData('passed'),reason:'   '};
    const blankControl = await post('result-validation-control',`/staff/entrance-examinations/results/${resultId}/record`,blank);
    assert.equal(blankControl.errorsInServerHtml,true);
    const blankPoll = await post('result-validation-interleaved',`/staff/entrance-examinations/results/${resultId}/record`,blank,1);
    assert.equal(blankPoll.errorsInServerHtml,true);
    const languageControl = await post('profile-language-control','/profile/language',{preferred_language:'en'});
    assert.equal(languageControl.languageFeedback,true);
    const language = await post('profile-language-interleaved','/profile/language',{preferred_language:'en'},1);
    assert.equal(language.getStatus,200);
    assert.equal(language.languageFeedback,true);
    const remembered = (await context.cookies()).find(cookie => cookie.name.startsWith('remember_'));
    assert.ok(remembered, 'The existing login remember option must issue its cookie.');
    const rememberedContext = await browser.newContext({reducedMotion:'reduce'});
    try {
        await rememberedContext.addCookies([remembered]);
        const rejectedPoll = await rememberedContext.request.get(base+'/notifications/poll', {
            headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Closure-Tag':'remember-background'}});
        assert.equal(rejectedPoll.status(),401, 'Background polling must not restore an absent session.');
        const retainedCookie = (await rememberedContext.cookies()).find(cookie => cookie.name === remembered.name);
        assert.equal(retainedCookie?.value,remembered.value, 'The remembered credential remains available to foreground navigation.');
        const rememberedPage = await rememberedContext.newPage();
        await rememberedPage.setExtraHTTPHeaders({'X-Closure-Tag':'remember-foreground'});
        const restored = await rememberedPage.goto(base+'/staff/entrance-examinations',{waitUntil:'domcontentloaded'});
        assert.equal(restored.status(),200);
        assert.equal(new URL(rememberedPage.url()).pathname,'/staff/entrance-examinations');
        const establishedPoll = await rememberedContext.request.get(base+'/notifications/poll', {
            headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest','X-Closure-Tag':'remember-established'}});
        assert.equal(establishedPoll.status(),200);
        evidence.remember_me = {background_status:rejectedPoll.status(),foreground_status:restored.status(),
            established_poll_status:establishedPoll.status(),remember_cookie_retained:true};
        save();
    } finally { await rememberedContext.close(); }
    evidence.characterization = 'REL-03 desired behavior: original reproduction orders now retain feedback and old input.';
    save(); console.log('PASS: corrected live file-session polling regression completed.');
})().catch(error=>{evidence.error=String(error.stack);save();console.error(error);process.exitCode=1;}).finally(async()=>{await browser?.close();});
