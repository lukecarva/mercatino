import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api, { ensureCsrf } from '@/lib/api'
import { createEcho, disconnectEcho } from '@/lib/echo'

// Modo mock (demo sem backend): dev-only, carregado por import() dinâmico.
const MOCK_PASSWORD = '123456'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)

  const isAuthenticated = computed(() => !!user.value)
  const isSeller = computed(() => !!user.value?.is_seller)
  const isBuyer = computed(() => !!user.value)

  // Modo mock (dev-only): sinalizado por flag no localStorage.
  const isMock = () => import.meta.env.DEV && !!localStorage.getItem('auth_mock')

  async function fetchUser() {
    // Mock bypass: restaura usuário de teste sem bater na API.
    if (import.meta.env.DEV && isMock()) {
      const { MOCK_USERS } = await import('@/lib/mocks')
      const email = localStorage.getItem('mock_user_email')
      user.value = MOCK_USERS.find(u => u.email === email) ?? MOCK_USERS[0]
      return
    }
    try {
      // suppressAuthRedirect: visitante não-logado (401) não deve ser jogado ao login.
      const { data } = await api.get('/me', { suppressAuthRedirect: true })
      user.value = data.data
      if (isSeller.value) {
        try { createEcho() } catch { /* WS init non-critical */ }
      }
    } catch (err) {
      // 401 => não autenticado. Erros de rede transitórios não apagam nada.
      if (err?.response?.status === 401) user.value = null
    }
  }

  async function login(credentials) {
    // Mock bypass (dev-only): MOCK_USER com senha "123456" autentica sem backend.
    if (import.meta.env.DEV) {
      const { MOCK_USERS } = await import('@/lib/mocks')
      const mockUser = MOCK_USERS.find(u => u.email === credentials.email)
      if (mockUser && credentials.password === MOCK_PASSWORD) {
        localStorage.setItem('auth_mock', '1')
        localStorage.setItem('mock_user_email', mockUser.email)
        user.value = mockUser
        return
      }
    }
    // Login real por sessão (cookie). A API responde { data: {...user...} }.
    await ensureCsrf()
    const { data } = await api.post('/auth/login', credentials)
    user.value = data.data
    if (isSeller.value) {
      try { createEcho() } catch { /* WS init non-critical */ }
    }
  }

  async function register(payload) {
    await ensureCsrf()
    const { data } = await api.post('/auth/register', payload)
    user.value = data.data
  }

  async function logout() {
    if (import.meta.env.DEV && isMock()) {
      localStorage.removeItem('auth_mock')
      localStorage.removeItem('mock_user_email')
    } else {
      try {
        await ensureCsrf()
        await api.post('/auth/logout')
      } catch { /* ignora */ }
    }
    user.value = null
    disconnectEcho()
  }

  function updateUser(partial) {
    user.value = { ...user.value, ...partial }
  }

  return { user, isAuthenticated, isSeller, isBuyer, fetchUser, login, register, logout, updateUser }
})
