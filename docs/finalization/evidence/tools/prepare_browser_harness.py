"""Reuse the existing disposable fixture without editing the repository test."""
import hashlib
import pathlib

root = pathlib.Path(__file__).resolve().parents[4]
source = root / 'tests/browser/AdmissionEnrollmentBrowserTest.php'
text = source.read_text(encoding='utf-8-sig')
start = text.index('        return [\'admission\'')
end = text.index(';', start) + 1
text = text[:start] + "        return ['roles' => ['roles']];" + text[end:]
replacements = {
    'class AdmissionEnrollmentBrowserTest': 'class FinalizationBrowserTest',
    "$this->seedRoles();": "$this->seedRoles();\n        $this->seed(\\Database\\Seeders\\EntranceExaminationPermissionSeeder::class);",
    "storage_path('framework/testing/browser-flow-'": "base_path('docs/finalization/evidence/browser-isolated-'",
    "base_path('tests/browser/'.$script)": "base_path('docs/finalization/evidence/tools/browser-audit.cjs')",
    'microtime(true) + 330': 'microtime(true) + 3600',
}
for old, new in replacements.items():
    assert text.count(old) == 1, old
    text = text.replace(old, new)
destination = root / 'docs/finalization/evidence/tools/FinalizationBrowserTest.php'
destination.write_text(text, encoding='utf-8')
print('Derived audit fixture from', source.relative_to(root), 'SHA256', hashlib.sha256(source.read_bytes()).hexdigest())
