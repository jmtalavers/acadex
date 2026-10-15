import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('landing and login render without browser errors or horizontal overflow', async ({
    page,
}) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText(
        'Your campus.',
    );
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= window.innerWidth + 1,
        ),
    ).toBe(true);
    await page.getByRole('link', { name: 'Sign in', exact: true }).click();
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByLabel('Email address')).toBeVisible();
    await expect(page.getByLabel('Password', { exact: true })).toBeVisible();
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= window.innerWidth + 1,
        ),
    ).toBe(true);
    expect(errors).toEqual([]);
});

test('all role dashboards require authentication', async ({ page }) => {
    for (const path of [
        '/admin',
        '/registrar',
        '/faculty',
        '/accounting',
        '/department',
        '/student',
    ]) {
        await page.goto(path);
        await expect(page).toHaveURL(/\/login$/);
    }
});

test('invalid credentials receive an accessible error', async ({ page }) => {
    await page.goto('/login');
    await page
        .getByLabel('Email address')
        .fill(`phase1-${randomUUID()}@example.test`);
    await page.getByLabel('Password', { exact: true }).fill('invalid-password');
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
    await expect(
        page.getByText('These credentials do not match our records.'),
    ).toBeVisible();
    await expect(page).toHaveURL(/\/login$/);
});

test('registration is hidden and denied when the school has not enabled it', async ({
    page,
    request,
}) => {
    const response = await request.get('/register');
    test.skip(
        response.status() !== 403,
        'The school has explicitly enabled registration; this test does not modify its settings.',
    );
    await page.goto('/login');
    await expect(page.getByRole('link', { name: 'Sign up' })).toHaveCount(0);
    await page.goto('/');
    await expect(
        page.getByRole('link', { name: 'Create an account' }),
    ).toHaveCount(0);
});

test('the portal stays bright in dark system mode and supports keyboard navigation', async ({
    page,
}) => {
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.goto('/login');
    await expect(page.locator('html')).not.toHaveClass(/dark/);
    await page.getByLabel('Email address').focus();
    await page.keyboard.press('Tab');
    await expect(page.getByLabel('Password', { exact: true })).toBeFocused();
});
