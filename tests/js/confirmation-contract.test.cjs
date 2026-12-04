const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');

test('public and authenticated layouts load one shared confirmation stylesheet after page styles', () => {
    for (const [file, pageStyles] of [
        ['resources/views/layouts/public.blade.php', "@yield('styles')"],
        ['resources/views/vendor/adminlte/page.blade.php', "@yield('css')"],
    ]) {
        const source = read(file);
        assert.equal(source.match(/asset\('css\/confirmation-dialogs.css'\)/g).length, 1);
        assert.ok(source.indexOf("asset('css/confirmation-dialogs.css')") > source.indexOf(pageStyles));
        assert.equal(source.match(/<x-dtc.confirm-modal\s*\/>/g).length, 1);
    }
});

test('confirmation geometry and tones have one stylesheet owner', () => {
    for (const file of fs.readdirSync(path.join(root, 'public/css'))) {
        if (!file.endsWith('.css') || file === 'confirmation-dialogs.css') continue;
        const source = read('public/css/' + file)
            .replaceAll(':not(.dtc-confirm-modal)', '')
            .replaceAll(':not(:where(.dtc-confirm-modal *))', '');
        assert.doesNotMatch(source, /\.dtc-confirm-(?:modal|ok|cancel|title|message|icon-wrap|preview)\b|#dtcConfirmModal|\.dtc-avatar-confirm/, file);
    }
});

test('photo previews reuse the shared confirmation and preserve crop and upload controls', () => {
    const component = read('resources/views/components/dtc/confirm-modal.blade.php');
    assert.match(component, /id="dtcConfirmPreview"[^>]*hidden/);
    assert.match(component, /id="dtcConfirmError"[^>]*role="alert"/);
    const crop = read('resources/views/portal/partials/dashboard-avatar-modals.blade.php');
    assert.match(crop, /id="dashboardAvatarCropModal"/);
    assert.doesNotMatch(crop, /dashboardAvatarConfirmModal/);
    const script = read('public/js/dashboard-avatar.js');
    assert.match(script, /window\.dtcConfirm\.open/);
    assert.match(script, /transfer\.items\.add\(croppedFile\)/);
    assert.match(script, /URL\.revokeObjectURL\(previewUrl\)/);
});

test('appointment cancellation keeps distinct keep and cancel choices', () => {
    const source = read('resources/views/student/appointments/advising.blade.php');
    assert.match(source, /data-dtc-confirm-ok="Cancel appointment"/);
    assert.match(source, /data-dtc-confirm-cancel="Keep appointment"/);
});
