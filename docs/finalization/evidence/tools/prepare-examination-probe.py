"""Instrument a copy of the failing browser test; preserve every original assertion."""
from pathlib import Path

root = Path(__file__).resolve().parents[4]
out = Path(__file__).resolve().parent
php = (root / 'tests/browser/EntranceExaminationBrowserTest.php').read_text(encoding='utf-8')
php = php.replace('class EntranceExaminationBrowserTest', 'class FinalizationExaminationProbeTest', 1)
php = php.replace("storage_path('framework/testing/exam-browser-'", "storage_path('framework/testing/exam-browser-probe-'", 1)
php = php.replace("base_path('tests/browser/entrance-examination.cjs')",
                  "base_path('docs/finalization/evidence/tools/examination-probe.cjs')", 1)
marker = "            $this->assertSame(0, $status['exitcode'],"
assert php.count(marker) == 1
php = php.replace(marker, """            file_put_contents($directory.'/database-proof.json', json_encode([
                'actual_database' => DB::selectOne('SELECT DATABASE() AS name')->name,
                'saved_session_count' => EntranceExaminationSession::where('venue', 'Registrar browser room')->where('capacity', 25)->count(),
                'session_created_events' => DB::table('entrance_examination_events')->where('action', 'session-created')->count(),
                'confirmed_booking_count' => EntranceExaminationBooking::where('admission_case_id', $case->id)->where('status', 'confirmed')->count(),
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
""" + marker, 1)
(out / 'FinalizationExaminationProbeTest.php').write_text(php, encoding='utf-8')

js = (root / 'tests/browser/entrance-examination.cjs').read_text(encoding='utf-8')
marker = "    await Promise.all([registrar.waitForNavigation({ waitUntil: 'domcontentloaded' }), registrar.getByRole('button', { name: 'Save session', exact: true }).click()]);"
assert js.count(marker) == 1
js = js.replace(marker, """    const auditNetwork = [];
    registrar.on('request', request => {
        if (['document', 'xhr', 'fetch'].includes(request.resourceType())) auditNetwork.push({event:'request', method:request.method(), path:new URL(request.url()).pathname, time:Date.now()});
    });
    registrar.on('response', response => {
        if (['document', 'xhr', 'fetch'].includes(response.request().resourceType())) auditNetwork.push({event:'response', status:response.status(), method:response.request().method(), path:new URL(response.url()).pathname, time:Date.now()});
    });
    const [auditNavigation] = await Promise.all([registrar.waitForNavigation({ waitUntil: 'domcontentloaded' }), registrar.getByRole('button', { name: 'Save session', exact: true }).click()]);
    const auditHtml = await auditNavigation.text();
    fs.writeFileSync(path.join(output, 'session-save-proof.json'), JSON.stringify({
        finalStatus:auditNavigation.status(), path:new URL(registrar.url()).pathname,
        successMessageInResponse:auditHtml.includes('Examination session saved.'),
        inlineSuccessCount:await registrar.locator('.alert-success').count(),
        successToasts:await registrar.locator('.dtc-toast.is-success').allTextContents(),
        validationMessages:await registrar.locator('[data-exam-errors]').allTextContents(),
        network:auditNetwork,
        scope:'Audit instrumentation only; the original success assertion remains below and database proof is collected before teardown.',
    }, null, 2));
    await registrar.screenshot({path:path.join(output, 'session-save-result.png'), fullPage:true});""", 1)
assert "await expect(registrar.locator('.alert-success')).toContainText('Examination session saved.');" in js
(out / 'examination-probe.cjs').write_text(js, encoding='utf-8')
print('Created instrumented copies; no original browser assertion changed.')
