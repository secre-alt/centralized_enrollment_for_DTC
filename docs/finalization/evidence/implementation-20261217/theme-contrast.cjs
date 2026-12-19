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
function frameContrast(frame) {
    const rgba = value => { const n=value.match(/[\d.]+/g).map(Number); assert.ok(n.length===3 || n.length===4); return [...n.slice(0,3),n[3]??1]; };
    const blend = (color,bg) => color.slice(0,3).map((n,i)=>n*color[3]+bg[i]*(1-color[3]));
    let bg=[255,255,255];
    for(const ancestor of [...frame.ancestors].reverse()) bg=blend(rgba(ancestor.background),bg);
    const fg=blend(rgba(frame.ancestors[0].color),bg);
    const luminance = rgb => rgb.map(n=>n/255).map(n=>n<=.04045?n/12.92:((n+.055)/1.055)**2.4).reduce((s,n,i)=>s+n*[.2126,.7152,.0722][i],0);
    const [light,dark]=[luminance(fg),luminance(bg)].sort((a,b)=>b-a);
    return (light+.05)/(dark+.05);
}
assert.equal(frameContrast({ancestors:[{color:'rgb(0, 0, 0)',background:'rgb(255, 255, 255)'}]}),21);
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
            fs.writeFileSync(path.join(out,'theme-contrast-results.json'),JSON.stringify(results,null,2));
            assert.ok(frames.every(frame=>frameContrast(frame)>=4.5), `${motion} ${method} ${iteration}: unreadable theme-transition frame`);
        }
        await page.screenshot({path:path.join(out,'theme-contrast-'+motion+'.png'),fullPage:true});
        await context.close();
    }
    assert.equal(results.cycles.length,16);assert.deepEqual(results.errors,[]);
    console.log('PASS: 16 actual-page theme cycles retain at least 4.5:1 term-text contrast in every captured frame.');
})().catch(e=>{console.error(e.stack);process.exitCode=1;}).finally(async()=>{fs.writeFileSync(path.join(out,'theme-contrast-results.json'),JSON.stringify(results,null,2));await browser?.close();});
