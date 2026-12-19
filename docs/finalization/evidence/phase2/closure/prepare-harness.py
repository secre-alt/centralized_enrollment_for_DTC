"""Derive audit-only fixtures; keep the user's registered tests untouched."""
from collections import Counter
from pathlib import Path
import re

out = Path(__file__).resolve().parent
root = out.parents[4]
source = (root / 'tests/browser/EntranceExaminationBrowserTest.php').read_text(encoding='utf-8')
fixture = source.replace('class EntranceExaminationBrowserTest', 'class ClosureBrowserTest')
fixture = fixture.replace("        $token = DB::transaction", """        if (getenv('CLOSURE_MODE') !== 'journey') {
            app(\\App\\Services\\AdmissionSettings::class)->save($staff, ['intent' => 'save',
                'school_year' => '2026-2027', 'semester' => 2, 'program_ids' => Program::pluck('id')->all(),
                'distinct_verifier' => true, 'access_minutes' => 60, 'session_minutes' => 30, 'enabled' => true]);
        }
        $token = DB::transaction""")
fixture = fixture.replace("'framework/testing/exam-browser-'", "'framework/testing/exam-closure-'")
fixture = fixture.replace("'BROWSER_EXAM_SESSION' => (string) $slot->id,", "'BROWSER_EXAM_SESSION' => (string) $slot->id, 'BROWSER_PROGRAM_ID' => (string) $program->id,\n            'BROWSER_RESULT_ID' => (string) $completed->attempt->id,")
fixture = fixture.replace("base_path('tests/browser/entrance-examination.cjs')", "base_path('docs/finalization/evidence/phase2/closure/'.(getenv('CLOSURE_MODE') === 'journey' ? 'journey.cjs' : 'probe.cjs'))")
fixture = fixture.replace("base_path('tests/Support/browser-testing-router.php')", "base_path('docs/finalization/evidence/phase2/closure/router.php')")
fixture = fixture.replace('        $browser = null;', '''        $listener2 = stream_socket_server('tcp://127.0.0.1:0');
        $address2 = stream_socket_get_name($listener2, false);
        fclose($listener2);
        $environment['BROWSER_SECOND_URL'] = 'http://'.$address2;
        $server2 = proc_open([PHP_BINARY, '-d', 'max_execution_time=120', '-S', $address2, '-t', public_path(), base_path('docs/finalization/evidence/phase2/closure/router.php')],
            [0 => ['pipe', 'r'], 1 => ['file', $directory.'/server2.out', 'w'], 2 => ['file', $directory.'/server2.err', 'w']], $pipes, base_path(), $environment);
        fclose($pipes[0]);
        file_put_contents(base_path('docs/finalization/evidence/phase2/closure/latest-'.getenv('CLOSURE_MODE').'.json'), json_encode(['directory' => $directory]));
        $browser = null;''')
begin = fixture.index("            $this->assertDatabaseHas('entrance_examination_bookings'")
end = fixture.index('        } finally {', begin)
original_assertions = fixture[begin:end]
fixture = fixture[:begin] + "            if (getenv('CLOSURE_MODE') === 'journey') {\n" + original_assertions + '''            } else {
                $this->assertSame('dtc_testing', DB::selectOne('SELECT DATABASE() AS name')->name);
                file_put_contents($directory.'/database-proof.json', json_encode([
                    'database' => DB::selectOne('SELECT DATABASE() AS name')->name,
                    'sessions' => EntranceExaminationSession::orderBy('id')->get(['id','venue','capacity','status'])->toArray(),
                    'attempt' => $completed->attempt->fresh()->only(['version','outcome','recorded_by','recorded_at']),
                    'student_profiles' => DB::table('student_profiles')->count(),
                    'payments' => DB::table('payments')->count(),
                    'events' => DB::table('entrance_examination_events')->count(),
                ], JSON_PRETTY_PRINT));
                $this->assertDatabaseCount('student_profiles', 0);
                $this->assertDatabaseCount('payments', 0);
                if (getenv('CLOSURE_MODE') === 'poll') {
                    $this->assertDatabaseCount('entrance_examination_sessions', 8);
                    $this->assertSame('failed', $completed->attempt->fresh()->outcome);
                    $this->assertSame(3, $completed->attempt->fresh()->version);
                    $this->assertSame(5, DB::table('entrance_examination_events')->where('action', 'session-created')->count());
                    $this->assertSame(2, DB::table('entrance_examination_events')->where('action', 'result-record')->count());
                }
            }
''' + fixture[end:]
fixture = fixture.replace('[$browser, $server]', '[$browser, $server, $server2]')
(out / 'ClosureBrowserTest.php').write_text(fixture, encoding='utf-8')

js = (root / 'tests/browser/entrance-examination.cjs').read_text(encoding='utf-8')
js = js.replace('browser.newContext({', "browser.newContext({ extraHTTPHeaders: {'X-Closure-Tag':'journey'},")
js = js.replace('results.push({ surface, theme, width, geometry });', "results.push({ surface, theme, width, geometry });\n            fs.writeFileSync(path.join(output, 'viewport-progress.json'), JSON.stringify(results,null,2));")
assert js.count('await page.waitForTimeout(450);') == 1
js = js.replace('await page.waitForTimeout(450);', '''await page.evaluate(async () => {
                await document.fonts.ready;
                const deadline = performance.now() + 5000;
                let prior = '', stable = 0;
                while (stable < 3) {
                    await new Promise(requestAnimationFrame);
                    const current = JSON.stringify([innerWidth, document.documentElement.scrollWidth,
                        ...[...document.querySelectorAll('.dtc-record-header, .exam-workspace, .dtc-page-header, .wiz-panel')].map(n => {
                            const r = n.getBoundingClientRect(); return [r.x,r.y,r.width,r.height];
                        })]);
                    stable = current === prior ? stable + 1 : 0; prior = current;
                    if (performance.now() > deadline) throw new Error('Layout did not settle within 5s');
                }
            });''')
# Every original assertion remains; only the settling mechanism changes in this audit copy.
assertions = lambda s: Counter(line.strip() for line in s.splitlines() if 'assert.' in line or 'await expect(' in line)
assert assertions(js) == assertions((root / 'tests/browser/entrance-examination.cjs').read_text(encoding='utf-8'))
(out / 'journey.cjs').write_text(js, encoding='utf-8')
print('Prepared guarded audit fixture and assertion-identical journey copy.')
