import { describe, it, expect, beforeEach, vi } from 'vitest'
import { setActivePinia, createPinia } from 'pinia'
import { useUiStore } from './ui'

beforeEach(() => setActivePinia(createPinia()))

describe('useUiStore', () => {
  describe('toast', () => {
    it('adiciona toast à lista', () => {
      const store = useUiStore()
      vi.useFakeTimers()
      store.toast('Olá mundo', 'success')
      expect(store.toasts).toHaveLength(1)
      expect(store.toasts[0].message).toBe('Olá mundo')
      expect(store.toasts[0].type).toBe('success')
      vi.useRealTimers()
    })
    it('remove o toast após o delay', () => {
      const store = useUiStore()
      vi.useFakeTimers()
      store.toast('Temporário', 'info', 100)
      expect(store.toasts).toHaveLength(1)
      vi.advanceTimersByTime(200)
      expect(store.toasts).toHaveLength(0)
      vi.useRealTimers()
    })
    it('dismissToast remove pelo id', () => {
      const store = useUiStore()
      vi.useFakeTimers()
      const id = store.toast('Teste', 'error')
      store.dismissToast(id)
      expect(store.toasts).toHaveLength(0)
      vi.useRealTimers()
    })
  })

  describe('modal', () => {
    it('abre e fecha modal por nome', () => {
      const store = useUiStore()
      expect(store.isModalOpen('confirm')).toBe(false)
      store.openModal('confirm', { id: 1 })
      expect(store.isModalOpen('confirm')).toBe(true)
      expect(store.getModalPayload('confirm')).toEqual({ id: 1 })
      store.closeModal('confirm')
      expect(store.isModalOpen('confirm')).toBe(false)
    })
  })
})
