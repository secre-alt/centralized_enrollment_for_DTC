// Run through AdmissionEnrollmentBrowserTest: real HTTP login, routes and rendered dialogs on dtc_testing.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium, expect } = require('@playwright/test');
assert.equal(process.env.APP_ENV,'testing');
assert.equal(process.env.DB_DATABASE,'dtc_testing');
assert.match(process.env.BROWSER_BASE_URL,/^http:\/\/127\.0\.0\.1:\d+$/);
const base=process.env.BROWSER_BASE_URL, output=process.env.BROWSER_OUTPUT;
const results=[],errors=[];
async function goto(page,url){const response=await page.goto(base+url,{waitUntil:'domcontentloaded'});assert.equal(response.status(),200,url);await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden({timeout:30000});}
async function checkDialog(page,trigger,role,name){
    for(const theme of ['light','dark']) for(const width of [390,768,1366]){
        await page.setViewportSize({width,height:900});
        await page.evaluate(theme=>{document.documentElement.classList.toggle('dtc-dark',theme==='dark');document.body.classList.toggle('dtc-dark',theme==='dark');},theme);
        await trigger.click();
        const dialog=page.locator('#dtcConfirmModal');
        await expect(dialog).toHaveAttribute('aria-hidden','false');
        assert.equal(await dialog.locator('#dtcConfirmIcon [data-confirm-icon]:visible').count(),1);
        const geometry=await dialog.evaluate(el=>{
            const card=el.querySelector('.modal-content'),buttons=[...el.querySelectorAll('button')].map(b=>b.getBoundingClientRect());
            const r=card.getBoundingClientRect(),s=getComputedStyle(card);
            return {width:r.width,left:r.left,right:r.right,radius:s.borderRadius,buttons:buttons.map(b=>({width:b.width,height:b.height,top:b.top})),title:el.querySelector('h2').textContent,label:el.querySelector('#dtcConfirmOk').textContent};
        });
        assert.equal(geometry.radius,'12px');assert.ok(geometry.width<=400&&geometry.left>=0&&geometry.right<=width);
        assert.ok(geometry.buttons.every(b=>b.height>=44));
        assert.ok(Math.abs(geometry.buttons[0].width-geometry.buttons[1].width)<1);
        assert.ok(Math.abs(geometry.buttons[0].height-geometry.buttons[1].height)<1);
        await page.keyboard.press('Tab');
        assert.ok(await dialog.evaluate(el=>el.contains(document.activeElement)));
        await page.screenshot({path:path.join(output,`confirmation-${role}-${name}-${theme}-${width}.png`)});
        await page.keyboard.press('Escape');
        await expect(dialog).toHaveAttribute('aria-hidden','true');
        await expect(trigger).toBeFocused();
        results.push({role,name,theme,width,...geometry});
    }
}
(async()=>{
    const browser=await chromium.launch({channel:process.env.BROWSER_CHANNEL||(process.platform==='win32'?'msedge':'chromium'),headless:true});
    let active;
    try{
        for(const role of ['admin','registrar','cashier','student','alumni','new_applicant']){
            const context=await browser.newContext({viewport:{width:1366,height:900},reducedMotion:'reduce'});
            const page=await context.newPage();active=page;
            page.setDefaultTimeout(15000);page.setDefaultNavigationTimeout(60000);
            page.on('pageerror',error=>errors.push({role,url:page.url(),message:error.message}));
            await goto(page,'/login');
            await page.locator('input[name="email"]:visible').fill(`browser-${role}@example.test`);
            await page.locator('input[name="password"]:visible').fill(process.env.BROWSER_PASSWORD);
            await Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded'}),page.locator('form:has(input[name="password"]) button[type="submit"]').click()]);
            assert.ok(!new URL(page.url()).pathname.includes('login'),`${role} login`);
            await expect(page.locator('.dtc-skeleton-preloader')).toBeHidden({timeout:30000});
            // Every role exercises its actual logout trigger. Force only the click when the mobile sidebar is collapsed.
            const logout=page.locator('[data-dtc-confirm-form="#logout-form"]');
            for(const theme of ['light','dark'])for(const width of [390,768,1366]){
                await page.setViewportSize({width,height:900});
                await page.evaluate(theme=>{document.documentElement.classList.toggle('dtc-dark',theme==='dark');document.body.classList.toggle('dtc-dark',theme==='dark');},theme);
                // Open the real navigation on small screens before interacting with its logout control.
                if(width<992 && !(await page.locator('body').evaluate(el=>el.classList.contains('sidebar-open')))) await page.locator('[data-widget="pushmenu"]').first().click();
                if(!(await logout.isVisible())) await page.locator('#dtcSidebarProfileToggle').click();
                await logout.click();await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-hidden','false');
                await expect(page.locator('#dtcConfirmOk')).toHaveText('Log out');
                await page.screenshot({path:path.join(output,`confirmation-${role}-logout-${theme}-${width}.png`)});
                await page.keyboard.press('Escape');
                await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-hidden','true');
                results.push({role,name:'logout',theme,width});
            }
            if(role==='admin'){
                await goto(page,'/admin/users');
                await checkDialog(page,page.locator('[data-dtc-confirm-title="Delete user?"]').first(),role,'delete-user');
            }else if(role==='registrar'){
                await goto(page,`/registrar/applications/${process.env.BROWSER_CONFIRM_APPLICATION}`);
                await checkDialog(page,page.locator('[data-dtc-confirm-title="Start review?"]'),role,'start-review');
                await goto(page,'/registrar/appointments');
                await checkDialog(page,page.locator('[data-dtc-confirm-title="Confirm appointment?"]').first(),role,'confirm-appointment');
            }else if(role==='cashier'){
                await goto(page,`/cashier/payments/${process.env.BROWSER_CONFIRM_ENROLLMENT}`);
                await checkDialog(page,page.locator('[data-dtc-confirm-title="Confirm cash payment?"]'),role,'record-payment');
                await goto(page,'/cashier/payments');
                await page.locator(`.dtc-payment-btn[data-url="${base}/cashier/payments/${process.env.BROWSER_CONFIRM_ENROLLMENT}"]`).click();
                const review=page.locator('#paymentModal');
                await expect(review).toBeVisible();
                await checkDialog(page,review.locator('[data-dtc-confirm-title="Confirm cash payment?"]'),role,'record-payment-nested');
                await expect(review).toBeVisible();
                await page.keyboard.press('Escape');
                await expect(review).toBeHidden();
            }else{
                if(role==='student'){
                    await goto(page,'/portal/advising?section=appointments');
                    const cancel=page.locator('[data-dtc-confirm-title="Cancel appointment?"]').first();
                    await checkDialog(page,cancel,role,'cancel-appointment');
                    await cancel.click();
                    await expect(page.locator('#dtcConfirmCancel')).toHaveText('Keep appointment');
                    await expect(page.locator('#dtcConfirmOk')).toHaveText('Cancel appointment');
                    await page.keyboard.press('Escape');
                }
            }
            await goto(page,['admin','registrar','cashier'].includes(role)?`/${role}/dashboard`:'/portal/dashboard');
            await page.evaluate(()=>{document.documentElement.classList.add('dtc-dark');document.body.classList.add('dtc-dark');});
            const image=Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=','base64');
            await page.locator('#dashboardAvatarInput').setInputFiles({name:'dialog-test.png',mimeType:'image/png',buffer:image});
            await expect(page.locator('#dashboardAvatarCropModal')).toBeVisible();
            await expect(page.locator('.cropper-container')).toBeVisible();
            await page.locator('#dashboardCropApply').click();
            await expect(page.locator('#dtcConfirmPreview')).toBeVisible();
            await expect(page.locator('#dtcConfirmOk')).toHaveText('Save photo');
            await page.screenshot({path:path.join(output,`confirmation-${role}-photo-preview.png`)});
            await page.keyboard.press('Escape');
            await expect(page.locator('#dashboardAvatarInput')).toHaveValue('');
            await expect(page.locator('[data-avatar-picker-trigger]')).toBeFocused();
            results.push({role,name:'photo-preview',theme:'dark',width:1366});
            await context.close();
            console.log(`PASS: ${role} confirmation checks`);
        }
        // Public admission uses its real six-step wizard, stopping at confirmation without submitting.
        const context=await browser.newContext({viewport:{width:1366,height:900},reducedMotion:'reduce'});
        const page=await context.newPage();active=page;
        page.on('pageerror',error=>errors.push({role:'public',message:error.message}));
        await goto(page,'/apply');
        await page.locator('#academic_status').selectOption('new_student');await page.locator('#program_id').selectOption(process.env.BROWSER_PROGRAM_ID);await page.locator('#wizNext').click();
        await page.locator('#first_name').fill('Dialog');await page.locator('#last_name').fill('Applicant');await page.locator('#gender').selectOption('male');await page.locator('#birthdate').fill('2005-01-01');await page.locator('#wizNext').click();
        await page.locator('#email').fill('confirmation-public@example.test');await page.locator('#country').fill('Philippines');await page.locator('#city_text').fill('Danao');await page.locator('#current_address').fill('Test Street');await page.locator('#wizNext').click();
        await page.locator('#education_status').selectOption('Graduated');await page.locator('#most_recent_school').fill('Test School');await page.locator('#school_year_completed').fill('2025-2026');
        await page.locator('#wizNext').click();await page.locator('#wizNext').click();await page.locator('#wizNext').click();
        await checkDialog(page,page.locator('#wizSubmit'),'public','submit-application');
        assert.deepEqual(errors,[],'Browser JavaScript errors');
        console.log(`PASS: ${results.length} actual dialog/theme/viewport checks across six authenticated roles and public admission. No destructive confirmation was submitted. Artifacts: ${output}`);
    }catch(error){if(active){await active.screenshot({path:path.join(output,'confirmation-failure.png')}).catch(()=>{});fs.writeFileSync(path.join(output,'confirmation-failure.html'),await active.content().catch(()=>''));}throw error;
    }finally{fs.writeFileSync(path.join(output,'confirmation-role-results.json'),JSON.stringify({results,errors},null,2));await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
