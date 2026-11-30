(function () {
    'use strict';
    document.querySelectorAll('[data-assessment-form]').forEach(function (form) {
        function sync() {
            var complete = form.elements.assessment_status.value === 'complete';
            form.elements.requirements_notes.required = !complete;
            form.elements.fee_confirmed.required = complete;
        }
        form.querySelectorAll('[name="assessment_status"]').forEach(function (input) {
            input.addEventListener('change', sync);
        });
        sync();
    });
    if (window.jQuery) {
        window.jQuery('[data-assessment-reopen]').modal('show');
    }
})();
