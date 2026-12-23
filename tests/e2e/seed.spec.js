const { test, expect } = require('./fixture');

test('U02 FR-01 guest session and login safeguards', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('#modal_email')).toBeVisible();
    const forged = await page.request.post('/login', {
        headers: { Accept: 'application/json' },
        data: { email: 'guest@example.test', password: 'invalid' },
    });
    expect(forged.status()).toBe(419);
});
