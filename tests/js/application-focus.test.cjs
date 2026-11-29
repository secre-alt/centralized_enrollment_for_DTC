const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

test('restoring an admission step leaves focus alone; navigation focuses its heading', () => {
    const source = fs.readFileSync(path.join(__dirname, '../../public/js/application-wizard.js'), 'utf8');
    let focusCount = 0;
    let savedStep = 1;
    const context = vm.createContext({
        TOTAL: 7, current: 1, panels: [], steps: [], connectors: [],
        loadDraft: () => ({ __step: savedStep }), saveDraft() {}, validateStep: () => true,
        btnPrev: { style: {} },
        btnNext: { classList: { add() {}, remove() {} } },
        btnSubmit: { classList: { add() {}, remove() {} } },
        document: {
            getElementById: () => null,
            querySelector: () => ({ setAttribute() {}, focus() { focusCount++; } }),
        },
        window: { scrollTo() {}, matchMedia: () => ({ matches: true }) },
    });
    vm.runInContext(source.slice(source.indexOf('    function goTo('), source.indexOf('    function validateStep(')), context);
    const restore = source.match(/    function restoreStep\(\) \{[\s\S]*?\n    \}/)[0];
    vm.runInContext(restore, context);
    for (const step of [1, 4]) {
        savedStep = step;
        vm.runInContext('restoreStep()', context);
        assert.equal(context.current, step);
        assert.equal(focusCount, 0, 'refresh should not focus the heading');
    }
    vm.runInContext('goTo(2, true)', context);
    assert.equal(context.current, 2);
    assert.equal(focusCount, 1, 'step navigation should still focus the heading');
});
