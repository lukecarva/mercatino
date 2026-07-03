import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { VueQueryPlugin } from '@tanstack/vue-query'
import { createI18n } from 'vue-i18n'

import router from '@/router'
import App from './App.vue'
import '@/styles/main.css'

// i18n (pt-BR padrão — sem messages por enquanto, expandir conforme necessário)
const i18n = createI18n({
  locale: 'pt-BR',
  fallbackLocale: 'pt-BR',
  messages: { 'pt-BR': {} },
})

const pinia = createPinia()

const app = createApp(App)

app.use(pinia)
app.use(router)
app.use(i18n)
app.use(VueQueryPlugin, {
  queryClientConfig: {
    defaultOptions: {
      queries: {
        staleTime: 1000 * 60 * 5, // 5 min
        retry: 1,
      },
    },
  },
})

// Ouvir eventos globais da API
window.addEventListener('auth:unauthorized', () => {
  router.push({ name: 'login' })
})

window.addEventListener('api:server-error', (e) => {
  // Tratado pelo ToastContainer via event bus
  window.dispatchEvent(new CustomEvent('toast', {
    detail: { message: e.detail?.message, type: 'error' },
  }))
})

app.mount('#app')
