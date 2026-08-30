import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

window.Pusher = Pusher

let echoInstance = null

// Raiz do backend (sem /api/v1) para o endpoint de autorização de canais.
const API_ROOT = String(import.meta.env.VITE_API_URL || '').replace(/\/api\/v1\/?$/, '')

function xsrfToken() {
  const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)
  return match ? decodeURIComponent(match[1]) : ''
}

// Modo cookie: canais privados autorizam via /broadcasting/auth usando a sessão
// (cookie) + header CSRF — sem Bearer token.
export function createEcho() {
  echoInstance = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_WS_KEY,
    wsHost: import.meta.env.VITE_WS_HOST,
    wsPort: import.meta.env.VITE_WS_PORT,
    forceTLS: false,
    disableStats: true,
    channelAuthorization: {
      endpoint: `${API_ROOT}/broadcasting/auth`,
      withCredentials: true,
      headers: {
        'X-XSRF-TOKEN': xsrfToken(),
      },
    },
  })
  return echoInstance
}

export function getEcho() {
  return echoInstance
}

export function disconnectEcho() {
  if (echoInstance) {
    echoInstance.disconnect()
    echoInstance = null
  }
}
