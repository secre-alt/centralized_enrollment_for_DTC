// Read-only real-page characterization: record the theme transition before choosing a correction.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium, expect} = require('@playwright/test');
assert.equal(process.env.APP_ENV,'testing');
assert.equal(process.env.DB_DATABASE,'dtc_testing');
const base=process.env.BROWSER_BASE_URL, out=process.env.BROWSER_OUTPUT;
assert.match(base,/^http:\/\/127\.0\.0\.1:\d+$/);
const results={cycles:[],errors:[]};
let browser;
(async()=>{
    browser=await chromium.launch({channel:'msedge',headless:true});
    for(const motion of ['reduce','no-preference']) {
        const context=await browser.newContext({viewport:{width:320,height:900},reducedMotion:motion});
        const page=await context.newPage();page.setDefaultNavigationTimeout(60000);
        page.on('pageerror',e=>results.errors.push(e.message));
        await page.goto(base+'/login',{waitUntil:'load'});
        await page.locator('#modal_email').fill('browser-student@example.test');
        await page.locator('#modal_password').fill(process.env.BROWSER_PASSWORD);
        await Promise.all([page.waitForNavigation({waitUntil:'load'}),page.locator('#dtcSignInForm button[type=submit]').click()]);
        await page.goto(base+'/portal/enrollment/create',{waitUntil:'load'});
        await expect(page.locator('.dtc-enrollment-term-row .font-weight-bold')).toBeVisible();
        for(const method of ['real-toggle','legacy-fixture']) for(let iteration=0;iteration<4;iteration++) {
            await page.evaluate(()=>{localStorage.setItem('dtc-ems-theme','dark');applyDtcTheme('dark');document.body.classList.remove('dark-mode');});
            await page.waitForTimeout(400);
            const frames=await page.evaluate(async method=>{
                const node=document.querySelector('.dtc-enrollment-term-row .font-weight-bold');
                const samples=[],start=performance.now();
                const capture=()=>{
                    const ancestors=[];for(let e=node;e;e=e.parentElement){const s=getComputedStyle(e);ancestors.push({tag:e.tagName,classes:e.className,color:s.color,background:s.backgroundColor,transition:s.transition});}
                    samples.push({ms:performance.now()-start,ancestors,html:document.documentElement.className,body:document.body.className,
                        animations:document.getAnimations().map(a=>({type:a.constructor.name,property:a.transitionProperty,playState:a.playState,progress:a.effect.getComputedTiming().progress}))});
                };
                capture();
                if(method==='real-toggle') toggleDtcTheme();
                else {localStorage.setItem('dtc-ems-theme','light');applyDtcTheme('light');document.documentElement.classList.toggle('dtc-dark',false);document.body.classList.toggle('dtc-dark',false);document.body.classList.toggle('dark-mode',false);}
                capture();
                while(performance.now()-start<700){await new Promise(requestAnimationFrame);capture();}
                return samples;
            },method);
            results.cycles.push({motion,method,iteration,frames});
            fs.writeFileSync(path.join(out,'theme-timing-results.json'),JSON.stringify(results,null,2));
        }
        await page.screenshot({path:path.join(out,'theme-timing-'+motion+'.png'),fullPage:true});
        await context.close();
    }
    assert.equal(results.cycles.length,16);assert.deepEqual(results.errors,[]);
    console.log('PASS: 16 actual-page timing characterizations; diagnostic only, not contrast acceptance.');
})().catch(e=>{console.error(e.stack);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'theme-timing-results.json'),JSON.stringify(results,null,2));await browser?.close();});
