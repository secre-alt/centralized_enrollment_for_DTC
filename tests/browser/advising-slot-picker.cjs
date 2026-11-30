// Render the real shared Blade picker without database fixtures, then exercise its script in Edge.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { execFileSync } = require('node:child_process');
const { chromium } = require('playwright');
process.chdir(path.resolve(__dirname, '../..'));

function render(selectedSlotId) {
    return execFileSync('php', ['-r', `
        require 'vendor/autoload.php';
        $app = require 'bootstrap/app.php';
        $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();
        $slots = collect([
            (new App\\Models\\AppointmentSlot)->forceFill(['id'=>1, 'date'=>'2026-12-02', 'start_time'=>'09:00:00', 'end_time'=>'09:30:00']),
            (new App\\Models\\AppointmentSlot)->forceFill(['id'=>2, 'date'=>'2026-12-03', 'start_time'=>'10:00:00', 'end_time'=>'10:30:00']),
            (new App\\Models\\AppointmentSlot)->forceFill(['id'=>3, 'date'=>'2027-01-04', 'start_time'=>'11:00:00', 'end_time'=>'11:30:00']),
        ]);
        echo view('partials.advising-slot-picker', [
            'slotDays'=>$slots->groupBy('date'), 'selectedSlotId'=>${selectedSlotId}, 'currentSlotId'=>1,
            'selectedAppointmentDate'=>${selectedSlotId} === 1 ? '2026-12-02' : '2026-12-03',
        ])->render();
    `], { encoding: 'utf8' });
}

(async () => {
    const browser = await chromium.launch(process.env.EDGE_BINARY
        ? { executablePath: process.env.EDGE_BINARY, headless: true }
        : { channel: 'msedge', headless: true });
    try {
        const page = await browser.newPage({ reducedMotion: 'reduce' });
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const css = ['dtc-theme', 'document-request-flow', 'pickup-picker', 'booking-create', 'advising-appointments']
            .map(name => fs.readFileSync(`public/css/${name}.css`, 'utf8').replace(/^@import.*$/gm, '')).join('\n');
        const script = fs.readFileSync('public/js/advising-appointments.js', 'utf8');
        for (const booking of [false, true]) {
            const picker = render(booking ? 2 : 1);
            const steps = booking ? `<ol class="dtc-advising-steps">${[0, 1, 2].map(i =>
                `<li><button type="button" data-appointment-step-target="${i}">${i}</button></li>`).join('')}</ol>` : '';
            await page.setContent(`<style>:root{--dtc-primary:#0f4cdb;--dtc-text:#1e293b;--dtc-text-secondary:#526174;--dtc-border:#e2e8f0;--dtc-surface:#fff;--dtc-surface-soft:#f8fafc}${css}</style>
                <main class="dr dtc-booking-page dtc-advising-reschedule">${steps}
                <form ${booking ? 'id="advising-booking-form"' : 'data-advising-form'}>
                ${booking ? '<section data-appointment-stage="0">Service</section><section data-appointment-stage="1">' : ''}
                ${picker}${booking ? '</section><section data-appointment-stage="2">' : ''}
                <textarea id="advising-purpose"></textarea>${booking ? '</section>' : ''}
                </form>${booking ? '<button data-appointment-next>Next</button><button data-appointment-back>Back</button><button data-appointment-submit>Submit</button>' : ''}
                </main><script>${script}</script>`);
            if (booking) await page.locator('[data-appointment-next]').click();
            assert.equal(await page.locator('input[name="appointment_slot_id"]:checked').inputValue(), booking ? '2' : '1');
            assert.equal(await page.locator('[data-calendar-prev]').isDisabled(), true);
            assert.equal(await page.locator('[data-calendar-month="2026-12"] .dp-month-grid > span').count(), 2);
            assert.equal(await page.locator('input[name="appointment_date"][value="2026-12-01"]').isDisabled(), true);
            assert.equal(await page.locator('input[name="appointment_date"][value^="2026-12-"]').count(), 31);
            await page.locator('[data-calendar-next]').click();
            assert.equal(await page.locator('[data-calendar-month="2027-01"]').isVisible(), true);
            assert.equal(await page.locator('[data-calendar-next]').isDisabled(), true);
            assert.equal(await page.locator('input[name="appointment_slot_id"]:checked').inputValue(), booking ? '2' : '1');
            await page.locator('.dp-day').filter({ has: page.locator('input[value="2027-01-04"]') }).click();
            assert.equal(await page.locator('input[name="appointment_slot_id"]:checked').count(), 0);
            assert.equal(await page.locator('[data-advising-date-panel="2027-01-04"]').isVisible(), true);
            assert.equal(await page.locator('form').evaluate(form => form.checkValidity()), false);
            await page.locator('[data-calendar-prev]').click();
            await page.locator('.dp-day').filter({ has: page.locator('input[value="2026-12-03"]') }).click();
            await page.locator('.dp-day').filter({ has: page.locator('input[value="2026-12-02"]') }).click();
            assert.equal(await page.locator('input[name="appointment_slot_id"]:checked').count(), 0);
            assert.equal(await page.locator('form').evaluate(form => form.checkValidity()), false);
            assert.equal(await page.locator('[data-advising-date-panel="2026-12-03"]').isHidden(), true);
            await page.locator('.dp-time').filter({ has: page.locator('input[value="1"]') }).click();
            assert.match(await page.locator('[data-advising-picked]').textContent(), /9:00 AM to 9:30 AM/);
            assert.equal(await page.locator('form').evaluate(form => form.checkValidity()), true);
            assert.equal(await page.locator('.dp-time:has(input:checked)').evaluate(slot => getComputedStyle(slot).backgroundColor), 'rgb(15, 76, 219)');
            assert.equal(await page.locator('.dp-day:has(input:checked) .dp-day-num').evaluate(day => getComputedStyle(day).color), 'rgb(255, 255, 255)');
            if (booking) {
                await page.locator('[data-appointment-next]').click();
                assert.equal(await page.locator('[data-appointment-submit]').isVisible(), true);
            }
            if (booking) await page.locator('[data-appointment-back]').click();
            for (const width of [320, 390, 1440]) {
                await page.setViewportSize({ width, height: 900 });
                for (const dark of [false, true]) {
                    await page.evaluate(dark => document.body.classList.toggle('dtc-dark', dark), dark);
                    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), false);
                    const calendar = await page.locator('.dp-calendar').boundingBox();
                    const times = await page.locator('.dp-times').boundingBox();
                    assert.ok(width < 768 ? times.y >= calendar.y + calendar.height : times.x >= calendar.x + calendar.width);
                }
            }
            if (!booking && process.env.PICKER_SCREENSHOT) {
                await page.evaluate(() => document.body.classList.remove('dtc-dark'));
                await page.screenshot({ path: process.env.PICKER_SCREENSHOT, fullPage: true, animations: 'disabled' });
            }
            console.log(`${booking ? 'Booking steps and restored selection' : 'Reschedule and current selection'}: calendar months, unavailable dates, day switching, required time, summary and responsive light/dark layouts passed`);
        }
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
