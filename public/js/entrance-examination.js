document.addEventListener('DOMContentLoaded', () => {
    const summary = document.querySelector('[data-exam-errors]');
    if (!summary) return;
    const form = document.querySelector('details[open] form, #exam-booking');
    summary.querySelectorAll('[data-error-field]').forEach((message, index) => {
        message.id = `exam-error-${index}`;
        [...(form?.elements || [])].filter(input => input.name === message.dataset.errorField && !input.disabled).forEach(input => {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', `${input.getAttribute('aria-describedby') || ''} ${message.id}`.trim());
        });
    });
    summary.focus();
});
