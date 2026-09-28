import { test, expect } from '@playwright/test'

/**
 * Fluxo crítico 2: Autenticação
 */
test.describe('Autenticação', () => {
  test('redireciona /checkout para /entrar se não autenticado', async ({ page }) => {
    await page.goto('/checkout')
    await expect(page).toHaveURL(/\/entrar/)
  })

  test('página de login renderiza corretamente', async ({ page }) => {
    await page.goto('/entrar')
    await expect(page.getByRole('heading', { name: /Entrar/i })).toBeVisible()
    await expect(page.getByPlaceholder(/seu@email/i)).toBeVisible()
    await expect(page.getByPlaceholder(/••••/)).toBeVisible()
  })

  test('página de cadastro renderiza corretamente', async ({ page }) => {
    await page.goto('/cadastrar')
    await expect(page.getByRole('heading', { name: /Criar conta/i })).toBeVisible()
  })

  test('link "Esqueci minha senha" navega para recuperação', async ({ page }) => {
    await page.goto('/entrar')
    await page.getByText(/Esqueci minha senha/i).click()
    await expect(page).toHaveURL(/\/recuperar-senha/)
  })
})
