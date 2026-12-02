document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-resource-group]').forEach(group => {
        const search = group.querySelector('[data-resource-search]');
        const status = group.querySelector('[data-resource-status]');
        const filter = () => {
            let visible = 0;
            group.querySelectorAll('[data-resource-name]').forEach(row => {
                row.hidden = !row.dataset.resourceName.toLocaleLowerCase().includes(search.value.trim().toLocaleLowerCase()) || (status.value && row.dataset.resourceActive !== status.value);
                if (!row.hidden) visible++;
            });
            group.querySelector('[data-resource-empty]').hidden = visible > 0;
        };
        search.addEventListener('input', filter);
        status.addEventListener('change', filter);
    });
    document.querySelectorAll('[data-availability-day]').forEach(day => {
        const ranges = day.querySelector('[data-availability-ranges]');
        day.dataset.nextRange = ranges.children.length;
        day.querySelector('[data-add-range]').addEventListener('click', () => {
            const row = ranges.querySelector('[data-availability-range]').cloneNode(true);
            const index = Number(day.dataset.nextRange);
            day.dataset.nextRange = index + 1;
            row.querySelectorAll('input').forEach(input => {
                input.value = '';
                input.name = input.name.replace(/\[\d+\]\[(start|end)\]$/, '[' + index + '][$1]');
            });
            ranges.appendChild(row);
            row.querySelector('input').focus();
        });
        ranges.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-range]');
            if (!button) return;
            const row = button.closest('[data-availability-range]');
            if (ranges.children.length === 1) row.querySelectorAll('input').forEach(input => { input.value = ''; });
            else { row.remove(); day.querySelector('[data-add-range]').focus(); }
        });
    });
    const programFields = document.querySelectorAll('[data-timetable-program]');
    const sampleLink = document.getElementById('tt-sample-csv');
    const sampleProgram = document.getElementById('tt-import-program');
    const sampleYear = document.getElementById('tt-import-year');
    function updateSampleLink() {
        if (!sampleLink || !sampleProgram?.value || !sampleYear?.value) return;
        const params = new URLSearchParams({ program_id: sampleProgram.value, year_level: sampleYear.value });
        sampleLink.href = sampleLink.dataset.url + '?' + params.toString();
    }
    [sampleProgram, sampleYear].forEach(field => field?.addEventListener('change', updateSampleLink));
    updateSampleLink();
    programFields.forEach(field => field.addEventListener('change', function () {
        field.dataset.timetableEdited = '1';
        if (field === sampleProgram) updateSampleLink();
    }));
    document.addEventListener('dtc:program-selected', function (event) {
        programFields.forEach(field => {
            if (!field.dataset.timetableEdited) field.value = event.detail || field.options[0]?.value || '';
        });
        updateSampleLink();
        checkImportPreview();
    });
    const importForm = document.getElementById('tt-import-form');
    const importSave = document.getElementById('tt-import-save');
    const importSnapshot = importForm && importSave ? new URLSearchParams(new FormData(importForm)).toString() : null;
    let fileChanged = false;
    let importSaving = false;
    function checkImportPreview(event) {
        if (importSnapshot === null) return true;
        if (event?.target?.type === 'file') fileChanged = true;
        const stale = fileChanged || new URLSearchParams(new FormData(importForm)).toString() !== importSnapshot;
        document.getElementById('tt-import-stale').hidden = !stale;
        importSave.querySelector('button[type="submit"]').disabled = stale || importSaving;
        return !stale && !importSaving;
    }
    if (importForm && importSave) {
        importForm.addEventListener('input', checkImportPreview);
        importForm.addEventListener('change', checkImportPreview);
        importSave.addEventListener('submit', function (event) {
            if (!checkImportPreview()) {
                event.preventDefault();
                return;
            }
            importSaving = true;
            checkImportPreview();
        });
        window.addEventListener('pageshow', function () {
            importSaving = false;
            checkImportPreview();
        });
        checkImportPreview();
    }
    const editor = document.getElementById('tt-edit-form');
    const publication = document.querySelector('.tt-publish[data-ready]');
    if (!editor || !publication) return;

    const initial = new URLSearchParams(new FormData(editor)).toString();
    const restored = !!editor.querySelector('[data-restored-edits]');
    function update() {
        const dirty = restored || new URLSearchParams(new FormData(editor)).toString() !== initial;
        const disabled = dirty || publication.dataset.ready !== '1';
        document.getElementById('tt-unsaved').hidden = !dirty;
        publication.querySelectorAll('input[name="reviewed"], button[type="submit"]').forEach(control => {
            control.disabled = disabled;
        });
        if (dirty) publication.querySelector('input[name="reviewed"]').checked = false;
        return !disabled;
    }
    editor.addEventListener('input', update);
    editor.addEventListener('change', update);
    publication.addEventListener('submit', function (event) {
        if (!update()) event.preventDefault();
    });
    // Restored validation input must be saved before the saved version is published.
    update();
});
