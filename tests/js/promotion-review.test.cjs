const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/js/promotion-review.js', 'utf8');

function directoryFixture(saved, unavailable = false) {
    let focused = false, scroll;
    const summary = { focus() { focused = true; } };
    const directory = {
        addEventListener(type, handler) { this[type] = handler; },
        querySelectorAll() { return []; },
        querySelector() { return summary; },
    };
    const storage = {
        getItem() { if (unavailable) throw new Error('Storage unavailable'); return saved; },
        setItem(key, value) { if (unavailable) throw new Error('Storage unavailable'); saved = value; },
        removeItem() { saved = null; },
    };
    vm.runInNewContext(source, {
        URL, Number, location: { href: 'http://localhost/registrar/students?q=Ana&promotion_eligible=1&per_page=5&school_year=' },
        document: { querySelector(selector) { return selector === '[data-candidate-directory]' ? directory : null; } },
        sessionStorage: storage, requestAnimationFrame: callback => callback(),
        window: { scrollY: 123, scrollTo(x, y) { scroll = y; } },
    });
    return { directory, focused: () => focused, scroll: () => scroll, saved: () => saved };
}

test('returning after a candidate disappears restores list position and focuses the result count', () => {
    const fixture = directoryFixture(JSON.stringify({ url: '/registrar/students?per_page=5&promotion_eligible=1&q=Ana&type=students', id: 'promoted-record', y: 123 }));
    assert.equal(fixture.focused(), true);
    assert.equal(fixture.scroll(), 123);
    assert.equal(fixture.saved(), null);
});

test('a saved position from other filters is not applied', () => {
    const fixture = directoryFixture(JSON.stringify({ url: '/registrar/students?q=Other', id: 'other', y: 123 }));
    assert.equal(fixture.focused(), false);
    assert.equal(fixture.scroll(), undefined);
});

test('blocked storage or malformed state does not interrupt candidate navigation', () => {
    for (const unavailable of [false, true]) {
        const fixture = directoryFixture('{invalid', unavailable);
        const event = { target: { closest: () => ({ dataset: { promotionReview: '123' } }) } };
        assert.doesNotThrow(() => fixture.directory.click(event));
        assert.equal(fixture.scroll(), undefined);
    }
});
