(function () {
    function refresh(root) {
        root.querySelectorAll('[data-section-assignment-progress]').forEach(function (progress) {
            var review = progress.closest('.rg-enrollment-review');
            if (!review) return;

            var total = Number(progress.dataset.total) || 0;
            var assigned = Number(progress.dataset.assigned) || 0;
            var newlySelected = Array.from(review.querySelectorAll('.rg-section-choice-select'))
                .filter(function (select) { return select.value !== ''; }).length;
            var complete = Math.min(total, assigned + newlySelected);
            var count = progress.querySelector('[data-section-progress-count]');
            var bar = progress.querySelector('progress');
            var submit = review.querySelector('[data-section-progress-submit]');

            if (count) count.textContent = complete + ' of ' + total + ' assigned';
            if (bar) bar.value = complete;
            if (submit) submit.textContent = 'Assign sections (' + complete + ' of ' + total + ')';
        });
    }

    document.addEventListener('change', function (event) {
        if (event.target.matches('.rg-section-choice-select')) {
            refresh(event.target.closest('.rg-enrollment-review'));
        }
    });

    document.addEventListener('dtc:enrollment-review-loaded', function () {
        refresh(document);
        var error = document.querySelector('[data-section-assignment-error]');
        if (error) error.focus();
    });

    document.addEventListener('DOMContentLoaded', function () {
        refresh(document);
        var error = document.querySelector('[data-section-assignment-error]');
        if (error) error.focus();
    });
})();
