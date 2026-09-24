import { describe, it, expect, beforeEach } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useSearchStore } from './search'

beforeEach(() => setActivePinia(createPinia()))

describe('useSearchStore', () => {
  describe('setQuery', () => {
    it('atualiza query e reseta página', () => {
      const store = useSearchStore()
      store.setPage(3)
      store.setQuery('gucci')
      expect(store.query).toBe('gucci')
      expect(store.page).toBe(1)
    })
  })

  describe('setFilter / removeFilter', () => {
    it('adiciona um filtro simples', () => {
      const store = useSearchStore()
      store.setFilter('brand', 'gucci')
      expect(store.filters.brand).toBe('gucci')
    })
    it('adiciona filtro array', () => {
      const store = useSearchStore()
      store.setFilter('condition', ['like_new', 'new_tag'])
      expect(store.filters.condition).toEqual(['like_new', 'new_tag'])
    })
    it('remove um valor de array', () => {
      const store = useSearchStore()
      store.setFilter('condition', ['like_new', 'new_tag'])
      store.removeFilter('condition', 'like_new')
      expect(store.filters.condition).toEqual(['new_tag'])
    })
    it('remove filtro simples', () => {
      const store = useSearchStore()
      store.setFilter('brand', 'gucci')
      store.removeFilter('brand', 'gucci')
      expect(store.filters.brand).toBeUndefined()
    })
    it('reseta página ao filtrar', () => {
      const store = useSearchStore()
      store.setPage(5)
      store.setFilter('brand', 'prada')
      expect(store.page).toBe(1)
    })
  })

  describe('clearFilters', () => {
    it('remove todos os filtros e reseta página', () => {
      const store = useSearchStore()
      store.setFilter('brand', 'gucci')
      store.setFilter('condition', 'like_new')
      store.setPage(4)
      store.clearFilters()
      expect(store.filters).toEqual({})
      expect(store.page).toBe(1)
    })
  })

  describe('hasActiveFilters', () => {
    it('retorna false quando sem filtros', () => {
      const store = useSearchStore()
      expect(store.hasActiveFilters).toBe(false)
    })
    it('retorna true com filtro ativo', () => {
      const store = useSearchStore()
      store.setFilter('brand', 'gucci')
      expect(store.hasActiveFilters).toBe(true)
    })
    it('retorna false com array vazio', () => {
      const store = useSearchStore()
      store.setFilter('condition', [])
      expect(store.hasActiveFilters).toBe(false)
    })
  })

  describe('activeFilterChips', () => {
    it('gera chips para cada filtro ativo', () => {
      const store = useSearchStore()
      store.setFilter('brand', 'gucci')
      store.setFilter('condition', ['like_new', 'new_tag'])
      const chips = store.activeFilterChips
      expect(chips).toHaveLength(3)
      expect(chips.map(c => c.value)).toContain('gucci')
      expect(chips.map(c => c.value)).toContain('like_new')
      expect(chips.map(c => c.value)).toContain('new_tag')
    })
  })

  describe('toQueryParams', () => {
    it('serializa estado para query params', () => {
      const store = useSearchStore()
      store.setQuery('bolsa')
      store.setFilter('brand', 'gucci')
      store.setSort('price_asc')
      const params = store.toQueryParams()
      expect(params.q).toBe('bolsa')
      expect(params.brand).toBe('gucci')
      expect(params.sort).toBe('price_asc')
    })
    it('omite query vazia e sort padrão', () => {
      const store = useSearchStore()
      const params = store.toQueryParams()
      expect(params.q).toBeUndefined()
      expect(params.sort).toBeUndefined()
    })
    it('serializa array de filtros como string separada por vírgula', () => {
      const store = useSearchStore()
      store.setFilter('condition', ['like_new', 'new_tag'])
      const params = store.toQueryParams()
      expect(params.condition).toBe('like_new,new_tag')
    })
  })
})
