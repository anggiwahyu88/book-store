import { test, expect } from '@playwright/test';

// SESUAIKAN selector dengan halaman Login
async function loginPublisher(page) {
    await page.goto('/login');
    await page.locator('#email').fill('publisher@test.com');
    await page.locator('#password').fill('password');
    await page.locator('#isPublisher').check();   // aktifkan mode Publisher
    await page.getByRole('button', { name: 'Submit' }).click();
    await expect(page).not.toHaveURL(/\/login/);
}

test('E2E01 pengunjung melihat daftar buku di Home', async ({ page }) => {
    await page.goto('/');
    await expect(page.getByText('Belajar Laravel').first()).toBeVisible();
});

test('E2E02 tamu diarahkan ke login saat membuka kelola buku', async ({ page }) => {
    await page.goto('/book');
    await expect(page).toHaveURL(/\/login/);
});

test('E2E03 publisher login lalu melihat bukunya', async ({ page }) => {
    await loginPublisher(page);
    await page.goto('/book');
    await expect(page.getByText('Belajar Laravel').first()).toBeVisible();
});

test('E2E04 publisher membuka halaman upload', async ({ page }) => {
    await loginPublisher(page);
    await page.goto('/book/upload');
    await expect(page).toHaveURL(/\/book\/upload/);
    await expect(page.locator('form')).toBeVisible();
});