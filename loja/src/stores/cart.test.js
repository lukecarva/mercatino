import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useCartStore } from './cart'

// Mock da API
vi.mock('@/lib/api', () => ({
  default: {
    get:    vi.fn(),
    post:   vi.fn(),
    delete: vi.fn(),
  },
}))

import api from '@/lib/api'

beforeEach(() => {
  setActivePinia(createPinia())
  vi.clearAllMocks()
})

const mockSeller = { id: 1, store_name: 'Loja Teste', slug: 'loja-teste' }
const mockItem = (id) => ({
  id,
  price_snapshot: 10000,
  product: { id, title: `Produto ${id}`, slug: `produto-${id}`, seller: mockSeller, cover_image: null },
})

describe('useCartStore', () => {
  describe('fetchCart', () => {
    it('popula items e coupon a partir da API', async () => {
      const store = useCartStore()
      api.get.mockResolvedValue({
        data: { data: { items: [mockItem(1), mockItem(2)], coupon: null } },
      })
      await store.fetchCart()
      expect(store.items).toHaveLength(2)
      expect(store.coupon).toBeNull()
    })
  })

  describe('addItem', () => {
    it('atualiza items após adicionar', async () => {
      const store = useCartStore()
      api.post.mockResolvedValue({
        data: { data: { items: [mockItem(1)] } },
      })
      await store.addItem(1)
      expect(store.items).toHaveLength(1)
    })
  })

  describe('removeItem', () => {
    it('remove o item da lista localmente', async () => {
      const store = useCartStore()
      store.items = [mockItem(1), mockItem(2)]
      api.delete.mockResolvedValue({})
      await store.removeItem(1)
      expect(store.items).toHaveLength(1)
      expect(store.items[0].id).toBe(2)
    })
  })

  describe('groupedBySeller', () => {
    it('agrupa itens por vendedor', () => {
      const store = useCartStore()
      const seller2 = { id: 2, store_name: 'Outra Loja', slug: 'outra-loja' }
      store.items = [
        mockItem(1),
        mockItem(2),
        { ...mockItem(3), product: { ...mockItem(3).product, seller: seller2 } },
      ]
      const groups = store.groupedBySeller
      expect(groups).toHaveLength(2)
      expect(groups[0].items).toHaveLength(2)
      expect(groups[1].items).toHaveLength(1)
    })
  })

  describe('totalItems', () => {
    it('conta o total de itens', () => {
      const store = useCartStore()
      store.items = [mockItem(1), mockItem(2), mockItem(3)]
      expect(store.totalItems).toBe(3)
    })
  })

  describe('subtotal', () => {
    it('soma os price_snapshot', () => {
      const store = useCartStore()
      store.items = [mockItem(1), mockItem(2)] // 10000 + 10000 = 20000
      expect(store.subtotal).toBe(20000)
    })
  })
})
