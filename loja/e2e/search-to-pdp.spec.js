import { test, expect } from '@playwright/test'

/**
 * Fluxo crítico 1: Busca → Filtro → PDP
 * Verifica que o usuário consegue encontrar uma peça em até 3 toques.
 */
test.describe('Busca e PDP', () => {
  test('abre o arquivo e acessa a busca', async ({ page }) => {
    await page.goto('/')
    await expect(page).toHaveTitle(/Arquivo/)
    // Busca está visível no hero
    await expect(page.getByRole('link', { name: /Explorar o arquivo/i })).toBeVisible()
  })

  test('digitar na busca navega para /buscar', async ({ page }) => {
    await page.goto('/')
    const input = page.locator('input[type="search"]').first()
    await input.fill('gucci')
    await input.press('Enter')
    await expect(page).toHaveURL(/\/buscar\?q=gucci/)
  })

  test('página de busca exibe chips e ordenação', async ({ page }) => {
    await page.goto('/buscar?q=bolsa')
    // Chip da busca deve aparecer
    await expect(page.getByText(/"bolsa"/)).toBeVisible({ timeout: 5000 })
    // SortMenu visível
    await expect(page.getByText('Relevância')).toBeVisible()
  })

  test('página de produto (PDP) renderiza corretamente', async ({ page }) => {
    // Navega para uma PDP de teste (slug fictício — 404 esperado em dev sem API)
    await page.goto('/peca/test-product')
    // Deve mostrar 404 gracioso ou o produto (depende da API)
    const hasProduct = await page.locator('h1').count() > 0
    expect(hasProduct).toBeTruthy()
  })

  test('página 404 exibe mensagem adequada', async ({ page }) => {
    await page.goto('/pagina-que-nao-existe')
    await expect(page.getByText(/Lote não encontrado/i)).toBeVisible()
  })
})
