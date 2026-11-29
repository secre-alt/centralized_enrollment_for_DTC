const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup() {
    const events = {}, cropEvents = {}, nodes = {};
    for (const id of ['trigger', 'dashboardAvatarInput', 'dashboardCropImage', 'dashboardCropRotateLeft', 'dashboardCropRotateRight', 'dashboardCropApply']) {
        nodes[id] = { addEventListener(type, callback) { events[id + ':' + type] = callback; } };
    }
    let captured, submissions = [], revoked = [], destroyed = 0;
    const input = nodes.dashboardAvatarInput;
    Object.defineProperty(input, 'value', { set(value) { if (value === '') this.files = []; } });
    const cropModal = {
        on(name, callback) { cropEvents[name] = callback; },
        modal(state) { cropEvents[(state === 'hide' ? 'hidden' : 'shown') + '.bs.modal'](); },
    };
    const file = { type: 'image/jpeg', name: 'avatar.jpg' };
    class Cropper {
        destroy() { destroyed++; }
        getCroppedCanvas() { return { toBlob(callback) { callback({ type: 'image/jpeg' }); } }; }
    }
    const form = { requestSubmit() { submissions.push([...input.files]); } };
    vm.runInNewContext(fs.readFileSync('public/js/dashboard-avatar.js', 'utf8'), {
        document: { addEventListener(type, callback) { callback(); }, querySelector: () => nodes.trigger,
            getElementById: id => id === 'dashboardAvatarForm' ? form : nodes[id] },
        $: () => cropModal, Cropper,
        File: class { constructor() { return file; } },
        DataTransfer: class { constructor() { this.files = []; this.items = { add: file => this.files.push(file) }; } },
        URL: { createObjectURL: () => 'blob:cropped-preview', revokeObjectURL: value => revoked.push(value) },
        window: { dtcConfirm: { open(options) { captured = options; } } },
    });
    function crop() { cropEvents['shown.bs.modal'](); events['dashboardCropApply:click'](); }
    return { crop, input, file, preview: () => captured, submissions, revoked, destroyed: () => destroyed };
}

test('photo confirmation submits the cropped JPEG before preview cleanup clears the input', () => {
    const s = setup();
    s.crop();
    assert.equal(s.preview().previewSrc, 'blob:cropped-preview');
    assert.equal(s.preview().okLabel, 'Save photo');
    assert.equal(s.submissions.length, 0);
    s.preview().onConfirm();
    s.preview().onClose();
    assert.deepEqual(s.submissions, [[s.file]]);
    assert.deepEqual(s.revoked, ['blob:cropped-preview']);
    assert.deepEqual(s.input.files, []);
    assert.equal(s.destroyed(), 1);
});

test('cancelling a cropped preview releases it without uploading and permits another crop', () => {
    const s = setup();
    s.crop();
    s.preview().onClose();
    assert.equal(s.submissions.length, 0);
    assert.deepEqual(s.input.files, []);
    s.crop();
    assert.equal(s.preview().previewSrc, 'blob:cropped-preview');
    s.preview().onConfirm();
    assert.deepEqual(s.submissions, [[s.file]]);
});
