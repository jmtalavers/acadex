import { expect, test } from '@playwright/test';

async function signIn(page: import('@playwright/test').Page, email: string) {
    await page.goto('/login');
    await page.getByLabel('Email address').fill(email);
    await page
        .getByLabel('Password', { exact: true })
        .fill('CampusOne-Test-2026!');
    await page.getByRole('button', { name: 'Log in', exact: true }).click();
    await expect(page).not.toHaveURL(/\/login$/);
}

test('registrar can browse the working academic setup', async ({ page }) => {
    await signIn(page, 'registrar@campusone.test');
    await page.goto('/admin/academic');
    await expect(
        page.getByRole('heading', { name: 'Academic setup' }),
    ).toBeVisible();
    await expect(
        page.getByRole('link', { name: /Degree Programs/ }),
    ).toBeVisible();
    await page.getByRole('link', { name: /Subject Catalog/ }).click();
    await expect(page).toHaveURL(/\/admin\/academic\/courses$/);
    await expect(
        page.getByRole('heading', { name: 'Subject Catalog' }),
    ).toBeVisible();
    await expect(
        page.getByText('Mathematics in the Modern World'),
    ).toBeVisible();
});

test('student portal shows the linked academic record and sample classes', async ({
    page,
}) => {
    await signIn(page, 'student@campusone.test');
    await page.goto('/student');
    await expect(page.getByText('BS Information Technology')).toBeVisible();
    await expect(page.getByText('Current term: First Semester')).toBeVisible();
    await expect(
        page.getByText('Mathematics in the Modern World'),
    ).toBeVisible();
    await page.goto('/student/subjects');
    await expect(
        page.getByRole('heading', { name: 'Enrolled subjects' }),
    ).toBeVisible();
    await page
        .locator('a[href^="/student/subjects/"]')
        .filter({ hasText: 'IT-101' })
        .click();
    await expect(
        page.getByRole('heading', { name: 'Teacher announcements' }),
    ).toBeVisible();
    await expect(
        page.getByText('Welcome to Introduction to Computing'),
    ).toBeVisible();
    await expect(page.getByLabel('Add a comment').first()).toBeVisible();
    await page
        .getByLabel('Add a comment')
        .first()
        .fill('Can you share the course outline link?');
    await page.getByRole('button', { name: 'Post comment' }).first().click();
    await expect(
        page.getByText('Can you share the course outline link?').first(),
    ).toBeVisible();
    await page.goto('/student/courses');
    await expect(page).toHaveURL(/\/student\/subjects$/);
    await expect(
        page.getByRole('heading', { name: 'Enrolled subjects' }),
    ).toBeVisible();
    await expect(
        page.getByRole('link', { name: 'Register for classes' }),
    ).toHaveCount(0);
});
