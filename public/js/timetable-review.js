document.addEventListener('DOMContentLoaded', function () {
    const failedResource = document.querySelector('[data-reopen-resource]');
    if (failedResource && window.jQuery && window.jQuery.fn.modal) window.jQuery(failedResource).modal('show');
    document.querySelectorAll('a[href="#tt-create"], a[href="#tt-resources"]').forEach(link => {
        link.addEventListener('click', () => { document.querySelector(link.getAttribute('href')).open = true; });
    });
    if (['#tt-create', '#tt-resources'].includes(location.hash)) {
        const target = document.querySelector(location.hash);
        if (target) target.open = true;
        else {
            const link = Array.from(document.querySelectorAll('a')).find(a => a.textContent.trim() === (location.hash === '#tt-create' ? 'Create timetable' : 'Manage resources'));
            if (link) location.replace(link.href);
        }
    }
    document.querySelectorAll('.tt-start-options').forEach(container => {
        const options = Array.from(container.querySelectorAll(':scope > .tt-start-option'));
        if (!options.length) return;
        const grid = document.createElement('div');
        grid.className = 'tt-start-choice-grid';
        const order = ['manual', 'copy', 'import', 'demo'];
        const entries = options.map((option, index) => {
            const summary = option.querySelector(':scope > summary');
            const intent = option.querySelector('input[name="intent"]')?.value || 'copy';
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'tt-start-choice';
            if (intent === 'demo') button.classList.add('tt-start-demo');
            button.append(...Array.from(summary.childNodes, node => node.cloneNode(true)));
            let modal = option.querySelector('.tt-create-modal');
            if (!modal) {
                modal = document.createElement('div');
                modal.className = 'modal fade tt-create-modal';
                modal.id = 'tt-create-modal-' + intent;
                modal.tabIndex = -1;
                modal.setAttribute('role', 'dialog');
                modal.setAttribute('aria-hidden', 'true');
                modal.setAttribute('aria-labelledby', modal.id + '-title');
                modal.innerHTML = '<div class="modal-dialog modal-dialog-centered modal-lg" role="document"><div class="modal-content"><div class="modal-header"><h5 class="modal-title"></h5><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button></div><div class="modal-body"></div></div></div>';
                const title = modal.querySelector('.modal-title');
                title.id = modal.id + '-title';
                title.textContent = summary.firstChild.textContent.trim();
                const body = modal.querySelector('.modal-body');
                body.append(...Array.from(option.childNodes).filter(node => node !== summary));
                body.querySelectorAll('.tt-actions').forEach(actions => {
                    const cancel = document.createElement('button');
                    cancel.type = 'button';
                    cancel.className = 'dtc-btn dtc-btn-secondary';
                    cancel.dataset.dismiss = 'modal';
                    cancel.textContent = 'Cancel';
                    actions.classList.add('u-gap-8');
                    actions.prepend(cancel);
                });
            }
            if (modal) {
                container.after(modal);
                button.setAttribute('aria-haspopup', 'dialog');
                button.setAttribute('data-toggle', 'modal');
                button.setAttribute('data-target', '#' + modal.id);
            }
            option.id = 'tt-start-panel-' + index;
            const icon = document.createElement('i');
            icon.dataset.lucide = { manual: 'calendar-plus', copy: 'copy', import: 'upload', demo: 'play' }[intent];
            icon.setAttribute('aria-hidden', 'true');
            button.prepend(icon);
            button.setAttribute('aria-controls', modal.id);
            summary.hidden = true;
            return { option, button, intent, modal, initiallyOpen: option.open };
        });
        entries.sort((a, b) => order.indexOf(a.intent) - order.indexOf(b.intent));
        entries.forEach(entry => {
            entry.option.hidden = true;
            if (entry.intent !== 'demo') grid.appendChild(entry.button);
        });
        container.prepend(grid);
        const demo = entries.find(entry => entry.intent === 'demo');
        if (demo) container.appendChild(demo.button);
        container.classList.add('tt-start-enhanced');
        const restored = entries.find(entry => entry.initiallyOpen || (entry.intent === 'import' && location.hash === '#tt-import-preview'));
        if (restored && window.jQuery && window.jQuery.fn.modal) {
            const errors = document.querySelector('#timetable-workspace > .alert-danger');
            if (errors && !restored.modal.querySelector('.alert-danger')) restored.modal.querySelector('.modal-body').prepend(errors.cloneNode(true));
            window.jQuery(restored.modal).modal('show');
        }
        if (window.lucide) window.lucide.createIcons();
    });
    const resourceTabs = document.querySelector('[data-resource-tabs]');
    if (resourceTabs) {
        const buttons = resourceTabs.querySelectorAll('[data-resource-tab]');
        const groups = document.querySelectorAll('[data-resource-group]');
        const select = kind => {
            buttons.forEach(button => button.setAttribute('aria-pressed', String(button.dataset.resourceTab === kind)));
            groups.forEach(group => { group.hidden = group.dataset.resourceGroup !== kind; });
        };
        buttons.forEach(button => button.addEventListener('click', () => select(button.dataset.resourceTab)));
        select('room');
        resourceTabs.hidden = false;
    }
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
    if (editor && editor.dataset.availabilityUrl) {
        let revision = 0;
        let timer;
        let pending;
        const grids = Array.from(editor.querySelectorAll('[data-subject-index]')).filter(grid => grid.closest('.modal'));
        grids.forEach(grid => {
            const index = grid.dataset.subjectIndex;
            const field = name => editor.elements.namedItem('rows[' + index + '][' + name + ']');
            const room = field('room_id');
            const status = grid.querySelector('.tt-room-status');
            const options = Array.from(room.options).filter(option => option.value);
            options.forEach(option => { option.dataset.label = option.textContent; });
            const reset = () => {
                options.forEach(option => { option.textContent = option.dataset.label; });
                status.textContent = 'Not checked. Set meeting days and start/end times to check rooms. Capacity and facility are checked separately.';
                status.removeAttribute('data-state');
            };
            async function check() {
                const current = ++revision;
                if (pending) pending.abort();
                reset();
                if (!['pattern', 'start', 'end'].every(name => field(name).value)) return;
                status.textContent = 'Checking room availability…';
                const controller = new AbortController();
                pending = controller;
                const data = new FormData(editor);
                data.delete('_method');
                data.delete('action');
                data.set('subject_id', field('subject_id').value);
                try {
                    const response = await fetch(editor.dataset.availabilityUrl, { method: 'POST', body: data, headers: { Accept: 'application/json' }, signal: controller.signal });
                    const result = await response.json();
                    if (current !== revision) return;
                    if (!response.ok) throw new Error(Object.values(result.errors || {}).flat().join(' ') || result.message || 'Room check failed.');
                    const rooms = result.rooms;
                    options.forEach(option => {
                        const match = rooms.find(candidate => candidate.id === option.value);
                        option.textContent = option.dataset.label + (match ? (match.availability_issue ? ' — Occupied / check schedule' : ' — Free at this time') + (match.suitability_issue ? ' · Check suitability' : ' · Fits section') : ' — Not checked');
                    });
                    const selected = rooms.find(candidate => candidate.id === room.value);
                    status.dataset.state = selected ? (selected.issue ? 'conflict' : 'available') : 'unchecked';
                    status.replaceChildren();
                    if (selected) {
                        [
                            ['Schedule availability: ', selected.availability_issue, 'Free for these recurring meetings in this academic term.'],
                            ['Section suitability: ', selected.suitability_issue, 'Active room with enough seats and the required facility.'],
                        ].forEach(([label, issue, success]) => {
                            const line = document.createElement('span');
                            line.className = 'd-block';
                            line.dataset.result = issue ? 'issue' : 'ok';
                            line.textContent = label + (issue || success);
                            status.append(line);
                        });
                        if (selected.issue && !selected.availability_issue && !selected.suitability_issue) {
                            const line = document.createElement('span');
                            line.className = 'd-block';
                            line.dataset.result = 'issue';
                            line.textContent = 'Assignment check: ' + selected.issue;
                            status.append(line);
                        }
                        status.append(document.createTextNode('Preview only; save and publication recheck the complete timetable.'));
                    } else {
                        status.textContent = rooms.filter(candidate => !candidate.availability_issue).length + ' rooms free at this time; '
                            + rooms.filter(candidate => !candidate.availability_issue && !candidate.suitability_issue).length + ' also fit this section. Choose a room; this preview does not reserve it.';
                    }
                } catch (error) {
                    if (error.name !== 'AbortError' && current === revision) {
                        reset();
                        status.textContent = 'Not checked. ' + error.message + ' Try changing a field again; saving still checks the schedule.';
                    }
                }
            }
            const modal = grid.closest('.modal');
            if (window.jQuery) window.jQuery(modal).on('shown.bs.modal', () => {
                check();
                const error = modal.querySelector('.tt-issue[role="alert"]');
                const field = error?.closest('label')?.querySelector('.form-control');
                if (field) field.focus({ preventScroll: true });
            });
            grid.checkRooms = check;
        });
        editor.addEventListener('submit', () => {
            const active = grids.find(grid => grid.closest('.modal').classList.contains('show'));
            editor.elements.namedItem('_subject_index').value = active ? active.dataset.subjectIndex : '';
        });
        editor.addEventListener('input', () => {
            revision++;
            if (pending) pending.abort();
            clearTimeout(timer);
            grids.forEach(grid => {
                const status = grid.querySelector('.tt-room-status');
                status.textContent = 'Not checked. Timetable edits changed; checking when this subject is open.';
                status.removeAttribute('data-state');
                grid.querySelectorAll('select[name$="[room_id]"] option[data-label]').forEach(option => { option.textContent = option.dataset.label; });
            });
            const active = grids.find(grid => grid.closest('.modal').classList.contains('show'));
            if (active) timer = setTimeout(active.checkRooms, 350);
        });
        const restoredSubject = editor.querySelector('[data-reopen-subject]');
        if (restoredSubject && window.jQuery) window.jQuery(restoredSubject.closest('.modal')).modal('show');
    }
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
