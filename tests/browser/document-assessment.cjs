// Render the real assessment partial without database fixtures and exercise it in Edge.
const assert = require('node:assert/strict');
const path = require('node:path');
const fs = require('node:fs');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
process.chdir(path.resolve(__dirname, '../..'));

const html = execFileSync('php', ['-r', `
    require 'vendor/autoload.php';
    $app = require 'bootstrap/app.php';
    $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
    $app['request']->setLaravelSession($app['session']->driver());
    $document = (new App\\Models\\DocumentRequest)->forceFill([
        'id'=>13, 'document_type'=>'certification', 'copies'=>1, 'fee'=>'20.00',
        'assessment_status'=>'pending', 'assessment_version'=>0,
    ]);
    $document->setRelation('user', (new App\\Models\\User)->forceFill(['name'=>'Test requester']));
    session()->put('_old_input', [
        'assessment_document_id'=>'13', 'assessment_status'=>'complete',
        'assessment_version'=>0, 'operation_key'=>'test-operation',
        'requirements_notes'=>'Retain these notes',
    ]);
    $errors = (new Illuminate\\Support\\ViewErrorBag)->put('default',
        new Illuminate\\Support\\MessageBag(['fee_confirmed'=>'Confirm the saved fee.']));
    echo view('registrar.documents._assessment', compact('document', 'errors'))->render();
    $document->status = 'submitted';
    echo view('registrar.documents._status', ['req'=>$document, 'nextStatus'=>'processing'])->render();
`], { encoding: 'utf8' });

(async () => {
    const browser = await chromium.launch(process.env.EDGE_BINARY
        ? { executablePath: process.env.EDGE_BINARY, headless: true }
        : { channel: 'msedge', headless: true });
    try {
        for (const viewport of [{ width: 1440, height: 900 }, { width: 900, height: 500 }, { width: 390, height: 640 }]) {
            for (const dark of [false, true]) {
                const page = await browser.newPage({ viewport, reducedMotion: 'reduce' });
                await page.setContent('<!doctype html><meta charset="utf-8"><body class="' + (dark ? 'dtc-dark' : '') + '"><div class="registrar-workspace">' + html + '</div></body>');
                for (const file of ['public/vendor/adminlte/dist/css/adminlte.min.css', 'public/css/dtc-theme.css', 'public/css/registrar-workspace.css', 'public/css/portal-modals.css']) {
                    await page.addStyleTag({ content: fs.readFileSync(file, 'utf8').replace(/^@import.*$/gm, '') });
                }
                for (const file of ['public/vendor/jquery/jquery.min.js', 'public/vendor/bootstrap/js/bootstrap.bundle.min.js', 'public/js/document-assessment.js']) {
                    await page.addScriptTag({ path: file });
                }
                await page.locator('#assessmentModal13').waitFor({ state: 'visible' });
                assert.equal(await page.locator('[name="requirements_notes"]').inputValue(), 'Retain these notes');
                const result = await page.locator('[data-assessment-form]').evaluate(form => {
                    const notes = form.elements.requirements_notes;
                    const fee = form.elements.fee_confirmed;
                    const completeRequiresFee = !notes.required && fee.required && !form.checkValidity();
                    fee.checked = true;
                    const completeValid = form.checkValidity();
                    form.elements.assessment_status.value = 'incomplete';
                    form.querySelector('[value="incomplete"]').dispatchEvent(new Event('change'));
                    fee.checked = false;
                    notes.value = '';
                    const incompleteRequiresNotes = notes.required && !fee.required && !form.checkValidity();
                    notes.value = 'Bring clearance.';
                    const incompleteValid = form.checkValidity();
                    const footer = form.querySelector('.modal-footer').getBoundingClientRect();
                    const body = form.querySelector('.modal-body');
                    body.scrollTop = body.scrollHeight;
                    const footerAfterScroll = form.querySelector('.modal-footer').getBoundingClientRect();
                    return { completeRequiresFee, completeValid, incompleteRequiresNotes, incompleteValid,
                        footerVisible: footer.top >= 0 && footer.bottom <= innerHeight,
                        footerStable: footer.top === footerAfterScroll.top,
                        bodyScrollable: getComputedStyle(body).overflowY === 'auto',
                        shortViewportScrolls: innerHeight !== 500 || body.scrollTop > 0 };
                });
                for (const [check, passed] of Object.entries(result)) {
                    assert.equal(passed, true, `${viewport.width}x${viewport.height} dark=${dark}: ${check}`);
                }
                assert.equal(await page.locator('#assessmentModal13 .modal-footer button').first().textContent(), 'Save assessment');
                assert.equal(await page.locator('[name="assessment_status"]:checked').inputValue(), 'incomplete');
                const accent = await page.locator('[name="assessment_status"]').first().evaluate(el => ({
                    actual: getComputedStyle(el).accentColor,
                    expected: (() => { const probe = document.createElement('span'); probe.style.color = 'var(--dtc-primary)'; el.after(probe); const color = getComputedStyle(probe).color; probe.remove(); return color; })(),
                }));
                assert.equal(accent.actual, accent.expected, 'Selected assessment uses the system primary color');
                fs.mkdirSync('storage/framework/testing', { recursive: true });
                await page.screenshot({ path: `storage/framework/testing/document-assessment-${viewport.width}-${dark ? 'dark' : 'light'}.png` });
                await page.evaluate(() => { window.jQuery('#assessmentModal13').modal('hide'); window.jQuery('#statusModal13').modal('show'); });
                await page.locator('#statusModal13').waitFor({ state: 'visible' });
                assert.equal(await page.locator('#statusModal13 .modal-footer button').count(), 2);
                assert.equal(await page.locator('#statusModal13 .modal-footer button').first().textContent(), 'Mark as processing');
                assert.ok(await page.locator('#statusModal13').getByText(/Status moves one step/).isVisible());
                assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'No horizontal overflow');
                fs.mkdirSync('storage/framework/testing', { recursive: true });
                await page.screenshot({ path: `storage/framework/testing/document-status-${viewport.width}-${dark ? 'dark' : 'light'}.png` });
                await page.close();
            }
        }
        console.log('PASS: assessment recovery, conditional validation, and visible footer across 6 Edge viewport/theme cases.');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
