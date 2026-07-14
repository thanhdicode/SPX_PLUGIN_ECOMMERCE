const { test, expect } = require('@playwright/test');
test('checkout never exposes secrets', async ({ page }) => { await page.goto('/checkout/'); await expect(page.locator('body')).not.toContainText(/user_secret|app_secret|signature/i); });
