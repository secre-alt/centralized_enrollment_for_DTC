"""Prepare a supplemental raw-axe export gate without editing the legacy tools."""
import hashlib
import json
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
directory = out/'raw-browser'
assert not directory.exists()
directory.mkdir()
php_source = out/'broad-browser/FinalizationBrowserTest.php'
js_source = root/'docs/finalization/evidence/tools/browser-audit.cjs'
php = php_source.read_bytes()
js = js_source.read_bytes()
php_changes = [
    (b'class FinalizationBrowserTest extends',b'class RawAccessibilityBrowserTest extends'),
    (b'docs/finalization/evidence/tools/browser-audit.cjs',b'docs/finalization/evidence/implementation-20261217/raw-browser/raw-axe.cjs'),
]
js_changes = [
    (b'const widths = [320, 375, 430, 768, 1366, 1920];',b'const widths = [320, 1366]; // Supplemental full exports at the original axe widths; all six widths are qualified separately.'),
    (b'record.axe = {violations:',b"fs.writeFileSync(path.join(out, `${slug}-${theme}-${width}-axe.json`), JSON.stringify(axe, null, 2));\n                        record.axe = {violations:"),
    (b'if(failures.length) process.exitCode=1;',b"assert.equal(records.length, 280);\n    assert.equal(records.filter(r => r.axeError).length, 0);\n    assert.equal(fs.readdirSync(out).filter(n => n.endsWith('-axe.json')).length, 280);\n    if(failures.length) process.exitCode=1;"),
]
for old,new in php_changes:
    assert php.count(old) == 1
    php = php.replace(old,new,1)
for old,new in js_changes:
    assert js.count(old) == 1
    js = js.replace(old,new,1)
(directory/'RawAccessibilityBrowserTest.php').write_bytes(php)
(directory/'raw-axe.cjs').write_bytes(js)
inverse_php, inverse_js = php, js
for old,new in reversed(php_changes):
    inverse_php = inverse_php.replace(new,old,1)
for old,new in reversed(js_changes):
    inverse_js = inverse_js.replace(new,old,1)
assert inverse_php == php_source.read_bytes() and inverse_js == js_source.read_bytes()
record = {'purpose':'Supplemental full raw axe exports at the two original scan widths; not a replacement for six-width geometry/screenshots.',
          'source_sha256':{str(p.relative_to(root)):hashlib.sha256(p.read_bytes()).hexdigest() for p in [php_source,js_source]},
          'prepared_sha256':{str(p.relative_to(root)):hashlib.sha256(p.read_bytes()).hexdigest() for p in directory.iterdir()},
          'inverse_diff_restores_sources':True,
          'preserved':'All original role/page inventory, browser operations, deadlines, guards and assertions; new export-count assertions only.',
          'execution':'Not yet executed. Must wait for the current sequential database gate to finish.'}
(out/'batch-2b-raw-browser-fixture-review.json').write_text(json.dumps(record,indent=2),encoding='utf-8')
print(json.dumps(record,indent=2))
