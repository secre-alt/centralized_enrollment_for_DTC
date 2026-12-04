document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('pr-filter-form');
    const period = document.getElementById('pr-period');
    const from = document.getElementById('pr-from');
    const to = document.getElementById('pr-to');
    const hint = document.getElementById('pr-filter-hint');
    let pending;
    let submitting = false;
    function syncDates() {
        const custom = period.value === 'custom';
        form.querySelectorAll('.pr-custom').forEach(field => {
            field.hidden = !custom;
            field.querySelector('input').disabled = !custom;
            field.querySelector('input').required = custom;
        });
    }
    function validateRange() {
        to.setCustomValidity(period.value === 'custom' && from.value && to.value && from.value > to.value ? 'End date must be on or after the start date.' : '');
        return form.checkValidity();
    }
    form.addEventListener('change', function (event) {
        if (!event.target.matches('select,input[type="date"]')) return;
        clearTimeout(pending);
        syncDates();
        if (event.target === period && period.value === 'custom') {
            hint.textContent = 'Choose both dates. A valid date range applies automatically.';
            from.focus();
            return;
        }
        if (!validateRange()) {
            hint.textContent = form.querySelector(':invalid')?.validationMessage || 'Choose both dates to update the report.';
            return;
        }
        hint.textContent = 'Updating report shortly…';
        pending = setTimeout(function () { if (!submitting && validateRange()) form.requestSubmit(); }, period.value === 'custom' ? 750 : 350);
    });
    syncDates();
    hint.hidden = false;
    form.addEventListener('submit', function (event) {
        if (event.defaultPrevented) return;
        if (submitting || !validateRange()) { event.preventDefault(); return; }
        clearTimeout(pending);
        submitting = true;
        document.getElementById('payment-reports').setAttribute('aria-busy', 'true');
        document.getElementById('pr-loading').hidden = false;
    });
    window.addEventListener('pageshow', function () {
        clearTimeout(pending);
        submitting = false;
        // History restoration must match the rendered totals and export links.
        form.reset();
        syncDates();
        validateRange();
        document.getElementById('payment-reports').removeAttribute('aria-busy');
        document.getElementById('pr-loading').hidden = true;
        hint.textContent = 'Filters apply automatically.';
    });

    const canvas = document.getElementById('pr-collection-chart');
    if (!canvas) return;
    if (typeof Chart === 'undefined') {
        canvas.parentElement.hidden = true;
        document.getElementById('pr-chart-fallback').hidden = false;
        document.querySelector('.pr-chart-data').open = true;
        return;
    }
    const data = JSON.parse(document.getElementById('pr-chart-values').textContent);
    const theme = typeof getDtcChartTheme === 'function' ? getDtcChartTheme() : {};
    const peso = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' });
    const axisPeso = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP', maximumFractionDigits: 0 });
    function tickLimit(width) {
        return Math.max(2, Math.min(12, Math.floor((width - 72) / 72)));
    }
    const chart = new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: data.points.map(point => point.label),
            datasets: [
                { label: 'Gross collected', data: data.points.map(point => point.gross / 100), backgroundColor: '#0F4CDB', borderRadius: 3 },
                { label: 'Confirmed refunds', data: data.points.map(point => point.refunds / 100), backgroundColor: '#FFC72C', borderRadius: 3 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            onResize: (chart, size) => { chart.options.scales.x.ticks.maxTicksLimit = tickLimit(size.width); },
            animation: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 200 },
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: { beginAtZero: true, ticks: { color: theme.text, maxTicksLimit: 6, callback: value => axisPeso.format(value) }, grid: { color: theme.grid } },
                x: {
                    ticks: {
                        color: theme.text, autoSkip: true, maxTicksLimit: tickLimit(canvas.parentElement.clientWidth), maxRotation: 0,
                        callback: function (value) {
                            const label = this.getLabelForValue(value);
                            return data.interval === 'Daily' ? label.replace(/, \d{4}$/, '') : label.replace(/ (\d{2})(\d{2})$/, ' $2');
                        }
                    },
                    grid: { display: false }
                }
            },
            plugins: { legend: { position: 'bottom', labels: { color: theme.text, boxWidth: 12, boxHeight: 12, padding: 12 } }, tooltip: { backgroundColor: theme.tooltipBg, titleColor: theme.tooltipText, bodyColor: theme.tooltipText, callbacks: { label: context => context.dataset.label + ': ' + peso.format(context.parsed.y) } } }
        }
    });
    if (typeof registerDtcChart === 'function') registerDtcChart(chart);
    document.addEventListener('dtc:themechange', function () {
        if (typeof getDtcChartTheme === 'function') chart.options.plugins.legend.labels.color = getDtcChartTheme().text;
        chart.update();
    });
});
