const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

for (const role of ['admin', 'cashier']) {
    test(`${role} dashboard explains unavailable charts when the CDN fails`, () => {
        const source = fs.readFileSync(`resources/views/${role}/dashboard.blade.php`, 'utf8');
        const script = source.split("document.addEventListener('DOMContentLoaded', function () {")[1];
        const guard = script.slice(0, script.indexOf(role === 'admin' ? 'const chartTheme' : 'const ctx'));
        const replacements = [];
        const document = {
            querySelectorAll: () => [{ replaceWith: node => replacements.push(node) }],
            createElement: () => ({}),
        };
        vm.runInNewContext(`(function () { ${guard} throw Error('Chart initialization reached without Chart.js'); })()`, { document });
        assert.equal(replacements.length, 1);
        assert.equal(replacements[0].textContent, 'Chart unavailable. Summary figures remain available on this page.');
    });
}
