(function () {
    'use strict';

    function enhanceSavedActions() {
        document.querySelectorAll('.tt-record-table tbody tr').forEach(function (row) {
            var actionCell = row.querySelector('td[data-mobile-label="Actions"]');
            var link = actionCell && actionCell.querySelector('a');
            if (!actionCell || !link || actionCell.querySelector('.tt-saved-actions')) return;

            var url = new URL(link.href, window.location.href);
            var draftId = url.searchParams.get('timetable');
            if (!draftId) return;

            var isPublished = !link.textContent.includes('Continue');
            var group = row.querySelector('td[data-mobile-label="Student group"]')?.textContent.trim() || 'this timetable';
            var actions = document.createElement('div');
            actions.className = 'tt-saved-actions';

            link.className = 'dtc-icon-btn';
            link.setAttribute('aria-label', (isPublished ? 'View ' : 'Continue ') + group);
            link.title = isPublished ? 'View timetable' : 'Continue draft';
            link.textContent = '';
            var viewIcon = document.createElement('i');
            viewIcon.dataset.lucide = isPublished ? 'eye' : 'arrow-right';
            viewIcon.setAttribute('aria-hidden', 'true');
            link.appendChild(viewIcon);
            actions.appendChild(link);

            if (!isPublished) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = url.pathname + '/' + encodeURIComponent(draftId);
                var token = document.querySelector('meta[name="csrf-token"]');
                if (token) {
                    var csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = '_token';
                    csrf.value = token.content;
                    form.appendChild(csrf);
                }
                var method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'DELETE';
                form.appendChild(method);

                var deleteButton = document.createElement('button');
                deleteButton.type = 'button';
                deleteButton.className = 'dtc-icon-btn danger';
                deleteButton.setAttribute('aria-label', 'Delete ' + group);
                deleteButton.title = 'Delete timetable draft';
                deleteButton.dataset.dtcConfirm = '';
                deleteButton.dataset.dtcConfirmTone = 'danger';
                deleteButton.dataset.dtcConfirmTitle = 'Delete timetable draft?';
                deleteButton.dataset.dtcConfirmMessage = 'This draft and its unsaved timetable assignments will be permanently removed.';
                deleteButton.dataset.dtcConfirmOk = 'Delete';
                deleteButton.dataset.dtcConfirmForm = '#' + ('delete-timetable-' + draftId);
                form.id = 'delete-timetable-' + draftId;
                var deleteIcon = document.createElement('i');
                deleteIcon.dataset.lucide = 'trash-2';
                deleteIcon.setAttribute('aria-hidden', 'true');
                deleteButton.appendChild(deleteIcon);
                form.appendChild(deleteButton);
                actions.appendChild(form);
            }

            actionCell.textContent = '';
            actionCell.appendChild(actions);
        });

        if (window.lucide && typeof window.lucide.createIcons === 'function') {
            window.lucide.createIcons({ nodes: document.querySelectorAll('.tt-saved-actions [data-lucide]') });
        }
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enhanceSavedActions);
    else enhanceSavedActions();
}());
