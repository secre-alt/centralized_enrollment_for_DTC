// Real shared Blade markup and served assets; no database or application writes.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { pathToFileURL } = require('node:url');
const { chromium, expect } = require('@playwright/test');
const { AxeBuilder } = require('@axe-core/playwright');
const root = path.resolve(__dirname, '../..');
const output = path.join(root, 'storage/framework/testing/confirmation-standardization');
fs.mkdirSync(output, { recursive: true });
const before = process.argv.includes('--before');
const phase = before ? 'before' : 'after';
const markup = fs.readFileSync(path.join(root, 'resources/views/components/dtc/confirm-modal.blade.php'), 'utf8').replace(/\{\{--[\s\S]*?--\}\}/g, '');
const url = file => pathToFileURL(path.join(root, 'public', file)).href;
const results = [];
async function load(page, surface, theme) {
    const assets = ['css/dtc-theme.css', ...(surface === 'portal' ? ['vendor/adminlte/dist/css/adminlte.min.css', 'css/portal-modals.css'] : ['css/application.css', 'css/application-wizard.css'])];
    if (!before) assets.push('css/confirmation-dialogs.css');
    // Preserve the production load order: base framework first, confirmation stylesheet last.
    if (surface === 'portal') assets.unshift(assets.splice(1, 1)[0]);
    const html = `<!doctype html><html lang="en" class="${theme === 'dark' ? 'dtc-dark' : ''}"><head><meta charset="utf-8"><title>Confirmation checks</title>${assets.map(file => `<link rel="stylesheet" href="${url(file)}">`).join('')}</head><body><main><h1>Confirmation checks</h1><button id="opener">Open</button><form id="validation"><input required aria-label="Required value"><button data-dtc-confirm data-dtc-confirm-form="#validation" data-dtc-confirm-title="Submit request?">Submit</button></form></main>${markup}<script src="${url('js/dtc-feedback.js')}"></script></body></html>`;
    const fixture = path.join(output, `fixture-${surface}-${theme}-${phase}.html`);
    fs.writeFileSync(fixture, html);
    await page.goto(pathToFileURL(fixture).href);
}
async function dimensions(page) {
    return page.locator('#dtcConfirmModal').evaluate(modal => {
        const rect = el => { const r = el.getBoundingClientRect(); return { x:r.x, y:r.y, width:r.width, height:r.height }; };
        const card = modal.querySelector('.modal-content'), buttons = modal.querySelectorAll('button');
        const style = getComputedStyle(card);
        return {card:rect(card), buttons:[...buttons].map(rect), radius:style.borderRadius, padding:style.padding, font:style.fontFamily,
            titleSize:getComputedStyle(modal.querySelector('h2')).fontSize, icon:rect(modal.querySelector('.dtc-confirm-icon-wrap'))};
    });
}
(async () => {
    const browser = await chromium.launch({ executablePath: process.env.EDGE_BINARY || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', headless:true });
    try {
        const context = await browser.newContext({ reducedMotion:'reduce' });
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        for (const theme of ['light','dark']) for (const width of [320,768,1366]) {
            const sizes = {};
            for (const surface of ['public','portal']) {
                await page.setViewportSize({width,height:900});
                await load(page,surface,theme);
                await page.locator('#opener').focus();
                await page.evaluate(() => dtcConfirm.open({title:'Confirm appointment?',message:'The consultation appointment for {subject} will be confirmed.',subject:'Juan Dela Cruz',okLabel:'Confirm'}));
                await expect(page.locator('#dtcConfirmModal')).toHaveClass(/show/);
                sizes[surface] = await dimensions(page);
                await page.screenshot({path:path.join(output,`${phase}-${surface}-${theme}-${width}.png`)});
                if (!before) {
                    const d = sizes[surface];
                    assert.equal(d.radius,'12px'); assert.equal(d.titleSize,'18px'); assert.equal(d.icon.width,32);
                    assert.ok(d.card.x >= 0 && d.card.x+d.card.width <= width);
                    assert.ok(d.buttons.every(b=>b.height>=44));
                    assert.ok(Math.abs(d.buttons[0].width-d.buttons[1].width)<1);
                    assert.ok(Math.abs(d.buttons[0].height-d.buttons[1].height)<1);
                    assert.equal(await page.locator('#dtcConfirmModal').getAttribute('aria-modal'),'true');
                    for (const tone of ['neutral','success','warning','danger','info','informational']) {
                        await page.evaluate(()=>dtcConfirm.close());
                        await page.evaluate(tone=>dtcConfirm.open({tone,title:'Remove item?',message:'This item will be removed.',okLabel:'Remove'}),tone);
                        await expect(page.locator('#dtcConfirmModal')).toHaveClass(new RegExp(`is-${tone === 'informational'?'info':tone}`));
                        assert.equal(await page.locator('#dtcConfirmIcon [data-confirm-icon]:visible').count(),1);
                        const accessibility = await new AxeBuilder({page}).include('#dtcConfirmModal').withRules(['color-contrast','aria-dialog-name','button-name']).analyze();
                        assert.deepEqual(accessibility.violations,[],`${surface}/${theme}/${width}/${tone}: accessibility`);
                    }
                    await page.evaluate(()=>dtcConfirm.close());
                    await page.evaluate(()=>dtcConfirm.open({tone:'warning',title:'Return enrollment?',message:'The verified payment remains attached.',okLabel:'Return for subject replacement'}));
                    const long = await dimensions(page);
                    assert.ok(Math.abs(long.buttons[0].height-long.buttons[1].height)<1);
                    assert.ok(long.buttons.every(b=>b.x>=long.card.x && b.x+b.width<=long.card.x+long.card.width));
                    await page.screenshot({path:path.join(output,`after-warning-${surface}-${theme}-${width}.png`)});
                }
                results.push({surface,theme,width,dimensions:sizes[surface]});
                await page.evaluate(()=>dtcConfirm.close());
            }
            if (!before) assert.deepEqual(sizes.public,sizes.portal,`Public and portal dimensions differ: ${theme}/${width}`);
        }
        if (!before) {
            await load(page,'portal','light');
            await page.locator('#opener').focus();
            await page.evaluate(()=>dtcConfirm.open({tone:'danger',title:'Delete item?',message:'This cannot be undone.',okLabel:'Delete'}));
            await expect(page.locator('#dtcConfirmCancel')).toBeFocused();
            assert.equal(await page.locator('#dtcConfirmCancel').evaluate(el=>getComputedStyle(el).boxShadow),'none');
            await page.keyboard.press('Shift+Tab'); await expect(page.locator('#dtcConfirmOk')).toBeFocused();
            await page.keyboard.press('Tab'); await expect(page.locator('#dtcConfirmCancel')).toBeFocused();
            await page.evaluate(()=>document.querySelector('#opener').focus());
            assert.ok(await page.locator('#dtcConfirmModal').evaluate(el=>el.contains(document.activeElement)));
            await page.keyboard.press('Escape'); await expect(page.locator('#opener')).toBeFocused();
            await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-hidden','true');
            await page.locator('#validation button').click();
            await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-hidden','true');
            await page.locator('#validation input').fill('valid');
            await page.locator('#validation button').click();
            await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-hidden','false');
            await page.keyboard.press('Escape');
            // Reopen before the previous close animation timer could hide the new dialog.
            await page.emulateMedia({reducedMotion:'no-preference'});
            await page.evaluate(()=>{dtcConfirm.open({title:'First?'});dtcConfirm.close();dtcConfirm.open({title:'Second?'});});
            await page.waitForTimeout(240); await expect(page.locator('#dtcConfirmModal')).toBeVisible();
            await page.evaluate(()=>dtcConfirm.close());
            await page.evaluate(()=>{
                window.calls=0;
                dtcConfirm.open({title:'Delete item?',okLabel:'Delete',onConfirm:()=>{window.calls++;return new Promise((resolve,reject)=>{window.resolveAction=resolve;window.rejectAction=reject;});}});
            });
            await page.locator('#dtcConfirmOk').click();
            await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-busy','true');
            await expect(page.locator('#dtcConfirmOk')).toHaveText('Processing…');
            await page.evaluate(()=>document.querySelector('#dtcConfirmOk').click());
            await page.keyboard.press('Escape');
            assert.equal(await page.evaluate(()=>window.calls),1);
            await expect(page.locator('#dtcConfirmModal')).toBeVisible();
            await page.screenshot({path:path.join(output,'after-loading.png')});
            await page.evaluate(()=>window.rejectAction({response:{status:422,data:{errors:{value:['Enter a valid value.']}}}}));
            await expect(page.locator('#dtcConfirmOk')).toBeEnabled();
            await expect(page.locator('#dtcConfirmError')).toBeVisible();
            await expect(page.locator('#dtcConfirmError')).toHaveText('Enter a valid value.');
            await expect(page.locator('#dtcConfirmOk')).toHaveText('Delete');
            await page.locator('#dtcConfirmOk').click();
            await page.evaluate(()=>window.resolveAction());
            await expect(page.locator('#dtcConfirmModal')).toHaveAttribute('aria-hidden','true');
            await page.evaluate(()=>dtcConfirm.open({subject:'<img src=x onerror=alert(1)>',message:'Remove {subject}?',title:'Remove item?',onConfirm:()=>{throw new Error('Sync failure');}}));
            assert.equal(await page.locator('#dtcConfirmMessage img').count(),0);
            await page.locator('#dtcConfirmOk').click();
            await expect(page.locator('#dtcConfirmError')).toBeVisible();
            await expect(page.locator('#dtcConfirmOk')).toBeEnabled();
            await page.keyboard.press('Escape');
            await page.evaluate(()=>{
                window.closedPreview=0;
                dtcConfirm.open({trigger:document.querySelector('#opener'),title:'Use this profile photo?',message:'This will replace your current profile photo.',okLabel:'Save photo',
                    previewSrc:'data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="72" height="72"><rect width="72" height="72" fill="gray"/></svg>',
                    onClose:()=>window.closedPreview++});
            });
            await expect(page.locator('#dtcConfirmPreview')).toBeVisible();
            await expect(page.locator('.dtc-confirm-icon-wrap')).toBeHidden();
            await page.screenshot({path:path.join(output,'after-photo-preview.png')});
            await page.keyboard.press('Escape');
            assert.equal(await page.evaluate(()=>window.closedPreview),1);
            await expect(page.locator('#dtcConfirmPreview')).not.toHaveAttribute('src');
            // Preserve an already-inert region and restore a nested Bootstrap dialog's focus hook.
            await page.evaluate(()=>{
                const inert=document.createElement('aside');inert.id='already-inert';inert.inert=true;document.body.appendChild(inert);
                const underlying=document.createElement('section');underlying.className='modal show';underlying.id='underlying';underlying.style.display='block';
                underlying.tabIndex=-1;underlying.innerHTML='<button id="nested-opener">Nested action</button>';document.body.appendChild(underlying);
                window.enforced=0;window.jQuery=el=>({off:()=>{},data:()=>({_enforceFocus:()=>window.enforced++})});
                dtcConfirm.open({trigger:document.querySelector('#nested-opener'),title:'Nested confirmation?'});
            });
            await page.keyboard.press('Escape');
            await expect(page.locator('#nested-opener')).toBeFocused();
            assert.equal(await page.evaluate(()=>document.querySelector('#already-inert').inert),true);
            assert.equal(await page.evaluate(()=>window.enforced),1);
            await page.evaluate(()=>{document.querySelector('#underlying').remove();delete window.jQuery;});
            await page.emulateMedia({reducedMotion:'reduce'});
            await page.evaluate(()=>dtcConfirm.open({title:'Reduced motion?'}));
            assert.equal(await page.locator('#dtcConfirmModal').evaluate(el=>getComputedStyle(el).transitionDuration),'0s');
        }
        assert.deepEqual(errors,[]);
        console.log(`PASS: ${phase}: ${results.length} public/portal theme/viewport combinations${before?'':', six tone inputs, contrast, long labels, validation, focus, loading, duplicate clicks, errors and reduced motion'}`);
    } finally {
        fs.writeFileSync(path.join(output,`fixture-results-${phase}.json`),JSON.stringify(results,null,2));
        await browser.close();
    }
})().catch(error=>{console.error(error);process.exitCode=1;});
