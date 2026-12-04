/* Shared GET filters: automatic submission, loading feedback and active counts. */
(function () {
    'use strict';
    if (window.dtcSetFilterLoading) return;
    var filterSelector = 'form.dtc-fl, form.ph-filters';
    var pending = new Map();
    var submitting = new Set();

    function isAutomatic(form) {
        return form && form.matches(filterSelector) && (form.getAttribute('method') || 'get').toLowerCase() === 'get'
            && !form.hasAttribute('data-dtc-filter-live');
    }

    function validDates(form) {
        [['from', 'to'], ['date_from', 'date_to'], ['submitted_from', 'submitted_to'], ['pickup_from', 'pickup_to']].forEach(function (pair) {
            var from = form.elements.namedItem(pair[0]);
            var to = form.elements.namedItem(pair[1]);
            if (from && to && from.type === 'date' && to.type === 'date') {
                to.setCustomValidity(from.value && to.value && from.value > to.value ? 'End date must be on or after the start date.' : '');
            }
        });
        return form.checkValidity();
    }

    document.addEventListener('change', function (event) {
        var field = event.target;
        var form = field.form;
        if (!isAutomatic(form) || !field.matches('select, input:not([type="hidden"])') || field.disabled) return;
        // Collection-backed row limits already filter locally without navigating.
        if (field.matches('[data-table-rows-select]') && field.dataset.tableRowsServer !== 'true') return;
        clearTimeout(pending.get(form));
        if (submitting.has(form)) return;
        if (!validDates(form)) { form.reportValidity(); return; }
        pending.set(form, setTimeout(function () {
            pending.delete(form);
            if (!submitting.has(form) && validDates(form)) form.requestSubmit();
        }, 350));
    });

    window.dtcSetFilterLoading = function (form, loading) {
        if (!form) return;
        var status = form.querySelector('[data-filter-loading]');
        if (!status && loading) {
            status = document.createElement('div');
            status.className = 'dtc-filter-loading';
            status.setAttribute('data-filter-loading', '');
            status.setAttribute('role', 'status');
            status.textContent = 'Applying filters…';
            form.appendChild(status);
        }
        form.setAttribute('aria-busy', loading ? 'true' : 'false');
        if (status) status.hidden = !loading;
    };

    window.dtcApplyLocalFilters = function (container, apply) {
        window.dtcSetFilterLoading(container, true);
        // Let the browser paint the status before filtering existing rows.
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                try { apply(); }
                finally { window.dtcSetFilterLoading(container, false); }
            });
        });
    };

    document.addEventListener('submit', function (event) {
        if (isAutomatic(event.target) && !event.defaultPrevented) {
            var form = event.target;
            clearTimeout(pending.get(form));
            pending.delete(form);
            if (submitting.has(form) || !validDates(form)) {
                event.preventDefault();
                if (!submitting.has(form)) form.reportValidity();
                return;
            }
            // A changed filter starts at the first page, including named paginators.
            form.querySelectorAll('input[type="hidden"]').forEach(function (input) {
                if (input.name !== 'per_page' && (input.name === 'page' || input.name.endsWith('_page'))) input.remove();
            });
            submitting.add(form);
        }
        if (!event.defaultPrevented && event.target.matches('.dtc-fl, .ph-filters')) {
            window.dtcSetFilterLoading(event.target, true);
        }
    });
    document.addEventListener('click', function (event) {
        var link = event.target.closest('a.dtc-fl-clear, a.ph-clear, a.dtc-pay-search-clear, a.dq-clear, a.notice-tab, a.dq-chip, a.dtc-filter-pill, a.rg-appointment-tab');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.target === '_blank') return;
        var form = link.closest('form') || document.querySelector('form.dtc-fl, form.ph-filters');
        window.dtcSetFilterLoading(form, true);
    });
    window.addEventListener('pageshow', function () {
        pending.forEach(function (timer) { clearTimeout(timer); });
        pending.clear();
        submitting.clear();
        document.querySelectorAll(filterSelector).forEach(function (form) {
            if (isAutomatic(form)) { form.reset(); validDates(form); }
            form.dispatchEvent(new Event('input'));
        });
        document.querySelectorAll('[data-filter-loading]').forEach(function (status) {
            window.dtcSetFilterLoading(status.parentElement, false);
        });
    });

    function init(form) {
        var fields = form.querySelectorAll('[data-dtc-filter]');
        var search = form.querySelector('[data-dtc-filter-search]');
        var toggle = form.querySelector('[data-dtc-filter-toggle]');
        var badge  = form.querySelector('[data-dtc-filter-count]');
        var clear  = form.querySelectorAll('[data-dtc-clear]');
        if (!fields.length) return;

        function sync() {
            var count = 0;
            fields.forEach(function (el) {
                if (el.value && el.value.trim() !== '' && el.value !== el.getAttribute('data-dtc-filter-default')) count++;
            });

            if (badge) {
                badge.textContent = count;
                badge.hidden = count === 0;
            }
            if (toggle) toggle.classList.toggle('has-filters', count > 0);

            var anyActive = count > 0 || !!(search && search.value.trim() !== '');
            clear.forEach(function (el) { el.hidden = !anyActive; });
        }

        form.addEventListener('change', sync);
        form.addEventListener('input', sync);
        sync();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-dtc-filters]').forEach(init);
        document.querySelectorAll(filterSelector).forEach(function (form) {
            if ((form.getAttribute('method') || 'get').toLowerCase() !== 'get') return;
            Array.from(form.elements).forEach(function (field) {
                if (field.matches('[data-dtc-filter-submit], .dtc-fl-actions button[type="submit"], .ph-advanced-actions button[type="submit"]')) {
                    field.setAttribute('data-dtc-filter-submit', '');
                    field.hidden = true;
                }
            });
        });
    });
})();
