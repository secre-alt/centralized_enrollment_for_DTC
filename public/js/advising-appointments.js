document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('advising-booking-form') || document.querySelector('[data-advising-form]');
    if (!form) return;

    const panels = [...form.querySelectorAll('[data-appointment-stage]')];
    const steps = [...document.querySelectorAll('.dtc-advising-steps li')];
    const stepButtons = [...document.querySelectorAll('[data-appointment-step-target]')];
    const next = document.querySelector('[data-appointment-next]');
    const back = document.querySelector('[data-appointment-back]');
    const submit = document.querySelector('[data-appointment-submit]');
    const dateRail = form.querySelector('[data-advising-date-rail]');
    const datePanels = [...form.querySelectorAll('[data-advising-date-panel]')];
    const pickedTime = form.querySelector('[data-advising-picked]');
    const slotInputName = form.querySelector('[data-advising-slot-picker]').dataset.slotInputName || 'appointment_slot_id';
    const slotSelector = `input[name="${slotInputName}"]`;
    let current = Math.min(Number(form.dataset.startStep || 0), stepButtons.length - 1);

    function showDate(date) {
        datePanels.forEach(panel => {
            const active = panel.dataset.advisingDatePanel === date;
            panel.hidden = !active;
            const slots = [...panel.querySelectorAll(slotSelector)];
            slots.forEach((slot, index) => { slot.required = active && index === 0; });
            if (!active) slots.forEach(slot => { slot.checked = false; });
        });
        updatePickedTime();
    }

    function updatePickedTime() {
        const selected = form.querySelector(`${slotSelector}:checked`);
        pickedTime.textContent = selected ? `${selected.dataset.date} · ${selected.dataset.time}` : 'Choose an open time.';
        pickedTime.classList.toggle('has-value', !!selected);
    }

    function showStep(index) {
        current = index;
        panels.forEach(panel => { panel.hidden = Number(panel.dataset.appointmentStage) !== index; });
        steps.forEach((step, stepIndex) => {
            step.classList.toggle('is-current', stepIndex === index);
            step.classList.toggle('is-done', stepIndex < index);
            stepButtons[stepIndex].disabled = stepIndex > index;
            if (stepIndex === index) step.setAttribute('aria-current', 'step');
            else step.removeAttribute('aria-current');
        });
        next.hidden = index === stepButtons.length - 1;
        back.hidden = index === 0;
        submit.hidden = index !== stepButtons.length - 1;
        next.textContent = index === 0 ? 'Next: Choose time and date' : 'Next: Purpose';
        if (index === stepButtons.length - 1) form.querySelector('#advising-purpose').focus({ preventScroll: true });
    }

    dateRail.addEventListener('change', event => {
        if (event.target.name === 'appointment_date') showDate(event.target.value);
    });
    form.querySelectorAll(slotSelector).forEach(slot => slot.addEventListener('change', updatePickedTime));
    const months = [...dateRail.querySelectorAll('[data-calendar-month]')];
    const previousMonth = form.querySelector('[data-calendar-prev]');
    const nextMonth = form.querySelector('[data-calendar-next]');
    let monthIndex = Math.max(0, months.findIndex(month => !month.hidden));
    function showMonth(index) {
        monthIndex = index;
        months.forEach((month, i) => { month.hidden = i !== index; });
        previousMonth.disabled = index === 0;
        nextMonth.disabled = index === months.length - 1;
    }
    previousMonth.addEventListener('click', () => showMonth(Math.max(0, monthIndex - 1)));
    nextMonth.addEventListener('click', () => showMonth(Math.min(months.length - 1, monthIndex + 1)));
    showMonth(monthIndex);
    const selectedDate = dateRail.querySelector('input[name="appointment_date"]:checked') || dateRail.querySelector('input[name="appointment_date"]:not(:disabled)');
    if (selectedDate && !selectedDate.checked) selectedDate.checked = true;
    if (selectedDate) showDate(selectedDate.value);
    const enhancement = form.querySelector('[data-advising-enhancement]');
    const fallback = form.querySelector('[data-advising-fallback]');
    if (enhancement && fallback) {
        enhancement.disabled = false;
        enhancement.hidden = false;
        fallback.querySelector('select').disabled = true;
        fallback.hidden = true;
    }
    if (!panels.length) return;

    next.addEventListener('click', () => {
        const invalid = panels.filter(panel => Number(panel.dataset.appointmentStage) === current)
            .flatMap(panel => [...panel.querySelectorAll('[required]')])
            .find(control => !control.checkValidity());
        if (invalid) { invalid.reportValidity(); return; }
        showStep(current + 1);
    });
    back.addEventListener('click', () => showStep(current - 1));
    stepButtons.forEach(button => button.addEventListener('click', () => {
        const target = Number(button.dataset.appointmentStepTarget);
        if (target <= current) showStep(target);
    }));
    form.addEventListener('invalid', event => {
        const panel = event.target.closest('[data-appointment-stage]');
        if (panel) showStep(Number(panel.dataset.appointmentStage));
    }, true);
    form.addEventListener('keydown', event => {
        if (event.key === 'Enter' && current === 0 && event.target.tagName !== 'TEXTAREA') {
            event.preventDefault();
            next.click();
        }
    });
    form.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Submitting request…';
    });
    showStep(current);
});
