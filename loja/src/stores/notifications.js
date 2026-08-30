import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/lib/api'
import { getEcho } from '@/lib/echo'

export const useNotificationsStore = defineStore('notifications', () => {
  const list = ref([])
  const unreadCount = computed(() => list.value.filter((n) => !n.read_at).length)

  async function fetchNotifications() {
    try {
      const { data } = await api.get('/notifications')
      list.value = data.data ?? []
    } catch {
      // Fallback de demo apenas em dev (import() eliminado do bundle de produção).
      if (import.meta.env.DEV) {
        const { MOCK_NOTIFICATIONS } = await import('@/lib/mocks')
        list.value = MOCK_NOTIFICATIONS
      } else {
        list.value = []
      }
    }
  }

  async function markAllRead() {
    await api.post('/notifications/read-all')
    list.value = list.value.map((n) => ({ ...n, read_at: new Date().toISOString() }))
  }

  async function markRead(id) {
    await api.post(`/notifications/${id}/read`)
    const n = list.value.find((n) => n.id === id)
    if (n) n.read_at = new Date().toISOString()
  }

  function listenRealtime(userId) {
    const echo = getEcho()
    if (!echo) return
    echo.private(`App.Models.User.${userId}`)
      .notification((notification) => {
        list.value.unshift({ ...notification, read_at: null })
      })
  }

  return { list, unreadCount, fetchNotifications, markAllRead, markRead, listenRealtime }
})
