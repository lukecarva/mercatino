import axios from 'axios'

// Modo cookie (Sanctum SPA): a sessão vai num cookie httpOnly e o CSRF num
// cookie XSRF-TOKEN legível. `withCredentials: true` envia esses cookies e o
// axios copia o XSRF-TOKEN para o header X-XSRF-TOKEN automaticamente.
const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL,
  withCredentials: true,
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
  // axios 1.x só envia o header XSRF automaticamente em same-origin; em dev o SPA
  // (:5173) e a API (:8000) são origens distintas, então força o envio do token.
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

// Raiz do backend (sem o sufixo /api/v1) para alcançar /sanctum/csrf-cookie.
const API_ROOT = String(import.meta.env.VITE_API_URL || '').replace(/\/api\/v1\/?$/, '')

// Garante o cookie CSRF antes de requisições que mutam estado (login/register/logout).
let csrfReady = false
export async function ensureCsrf() {
  if (csrfReady) return
  await axios.get(`${API_ROOT}/sanctum/csrf-cookie`, { withCredentials: true })
  csrfReady = true
}

// Permite que a hidratação inicial (GET /me de um visitante) não force redirect ao login.
// Uso: api.get('/me', { suppressAuthRedirect: true })

// Modo mock (dev-only): curto-circuita a rede para o fallback MOCK_DATA das
// queries. Em produção, import.meta.env.DEV é false e o bloco é eliminado do bundle.
api.interceptors.request.use((config) => {
  if (import.meta.env.DEV && localStorage.getItem('auth_mock')) {
    return Promise.reject(Object.assign(new Error('mock-mode'), { isMock: true }))
  }
  return config
})

// Trata respostas de erro globalmente
api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const status = error.response?.status

    if (status === 401) {
      // Sessão expirada/ausente: o próximo login precisará renovar o CSRF.
      csrfReady = false
      if (!error.config?.suppressAuthRedirect) {
        window.dispatchEvent(new CustomEvent('auth:unauthorized'))
      }
    }

    if (status === 419) {
      // Token CSRF expirado — força renovação na próxima tentativa.
      csrfReady = false
    }

    if (status === 422) {
      // Erros de validação passam para o chamador tratar por campo
      return Promise.reject(error)
    }

    if (status >= 500) {
      window.dispatchEvent(new CustomEvent('api:server-error', {
        detail: { message: error.response?.data?.message || 'Erro interno. Tente novamente.' },
      }))
    }

    return Promise.reject(error)
  },
)

export default api
