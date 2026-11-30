(function () {
    'use strict';
    const form = document.querySelector('[data-promotion-form]');
    if (form) {
        const year = form.querySelector('[name="graduation_year"]');
        const confirm = form.querySelector('[data-promotion-confirm]');
        function updateMessage() {
            confirm.dataset.dtcConfirmMessage = 'Record ' + year.value + ' as the graduation year for {subject}. Student portal access will change to alumni access.';
        }
        year.addEventListener('change', updateMessage);
        year.addEventListener('input', updateMessage);
        updateMessage();
        const label = confirm.textContent;
        form.addEventListener('submit', function (event) {
            if (form.dataset.promotionSubmitting === 'true') { event.preventDefault(); return; }
            if (event.defaultPrevented || !form.checkValidity()) return;
            form.dataset.promotionSubmitting = 'true';
            confirm.disabled = true;
            confirm.textContent = 'Recording…';
        });
        window.addEventListener('pageshow', function () {
            delete form.dataset.promotionSubmitting;
            confirm.disabled = false;
            confirm.textContent = label;
        });
    }
    const directory = document.querySelector('[data-candidate-directory]');
    if (!directory) return;
    const storageKey = 'dtc-promotion-candidates';
    function normalized(url) {
        const parsed = new URL(url, location.href);
        Array.from(parsed.searchParams).forEach(([key, value]) => { if (!value) parsed.searchParams.delete(key); });
        if (!parsed.searchParams.has('type')) parsed.searchParams.set('type', 'students');
        parsed.searchParams.sort();
        return parsed.pathname + parsed.search;
    }
    directory.addEventListener('click', function (event) {
        const link = event.target.closest('[data-promotion-review]');
        if (!link) return;
        try {
            sessionStorage.setItem(storageKey, JSON.stringify({ url: normalized(location.href), y: window.scrollY, id: link.dataset.promotionReview }));
        } catch (_) { /* Navigation still works when browser storage is unavailable. */ }
    });
    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey));
        if (saved && saved.url === normalized(location.href)) {
            sessionStorage.removeItem(storageKey);
            requestAnimationFrame(() => requestAnimationFrame(() => {
                const link = Array.from(directory.querySelectorAll('[data-promotion-review]')).find(link => link.dataset.promotionReview === saved.id);
                const target = link || directory.querySelector('[data-candidate-summary]');
                if (target) target.focus({ preventScroll: true });
                if (Number.isFinite(saved.y)) window.scrollTo(0, saved.y);
            }));
        }
    } catch (_) { /* Ignore stale or unavailable browser storage. */ }
})();
