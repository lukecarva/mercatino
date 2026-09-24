import { config } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, vi } from 'vitest'

// Reseta Pinia antes de cada teste
beforeEach(() => {
  setActivePinia(createPinia())
})

// Mock do vue-router nos componentes
config.global.stubs = {
  RouterLink: { template: '<a><slot /></a>' },
  RouterView: { template: '<div />' },
}

// Mock global do fetch (ViaCEP, etc.)
global.fetch = vi.fn().mockResolvedValue({
  json: () => Promise.resolve({}),
})
