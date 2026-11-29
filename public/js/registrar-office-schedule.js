(() => {
    const form = document.getElementById('closure-form');
    if (!form) return;
    const fields = ['start_date', 'end_date', 'start_time', 'end_time'].map(name => form.elements.namedItem(name));
    const output = document.getElementById('closure-impact-count');
    const confirmation = document.getElementById('closure-impact');
    const confirmed = document.getElementById('closure-confirm');
    const token = document.getElementById('closure-impact-token');
    const submit = document.getElementById('closure-submit');
    let timer;
    let version = 0;
    const refreshImpact = () => {
        clearTimeout(timer);
        const current = ++version;
        confirmation.checked = false;
        confirmed.checked = false;
        confirmation.disabled = true;
        submit.disabled = true;
        token.value = '';
        const values = Object.fromEntries(fields.map(field => [field.name, field.value]));
        output.textContent = 'Select dates to check affected bookings.';
        if (!values.start_date || !values.end_date) return;
        if (values.end_date < values.start_date || Boolean(values.start_time) !== Boolean(values.end_time)
            || (values.start_time && (values.start_date !== values.end_date || values.end_time <= values.start_time))) {
            output.textContent = 'Use an ordered date range, or one date with both start and end times.';
            return;
        }
        output.textContent = 'Checking affected bookings…';
        timer = setTimeout(async () => {
            try {
                const response = await window.dtcFetch(form.dataset.impactUrl + '?' + new URLSearchParams(values), { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Impact check failed');
                const result = await response.json();
                if (current !== version) return;
                if (!Number.isInteger(result.affected_appointments) || typeof result.impact_token !== 'string' || !result.impact_token) throw new Error('Invalid impact response');
                output.textContent = result.affected_appointments + ' existing booking(s) affected. Retained for staff follow-up.';
                token.value = result.impact_token;
                confirmation.disabled = false;
            } catch (error) {
                if (current !== version) return;
                output.textContent = 'Unable to check affected bookings. Change a date or time to retry.';
            }
        }, 250);
    };
    fields.forEach(field => field.addEventListener('input', refreshImpact));
    document.getElementById('closure-impact-refresh').addEventListener('click', refreshImpact);
    [confirmation, confirmed].forEach(field => field.addEventListener('change', () => {
        submit.disabled = !token.value || !confirmation.checked || !confirmed.checked;
    }));
    form.addEventListener('submit', event => {
        if (!token.value || !confirmation.checked || !confirmed.checked) event.preventDefault();
        else submit.disabled = true;
    });
    refreshImpact();
})();
