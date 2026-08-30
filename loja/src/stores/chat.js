import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/lib/api'
import { getEcho } from '@/lib/echo'

export const useChatStore = defineStore('chat', () => {
  const conversations = ref([])
  const loading       = ref(false)
  const _channels     = []

  const totalUnread = computed(() =>
    conversations.value.reduce((sum, c) => sum + (c.unread_count ?? 0), 0)
  )

  async function fetchConversations() {
    loading.value = true
    try {
      const { data } = await api.get('/conversations')
      conversations.value = data.data ?? []
      _resubscribe()
    } catch {
      // silently ignore — badge just stays at 0
    } finally {
      loading.value = false
    }
  }

  function _resubscribe() {
    _unsubscribeAll()
    const echo = getEcho()
    if (!echo) return
    conversations.value.forEach(conv => {
      const ch = echo.private(`conversation.${conv.id}`)
        .listen('.message.sent', (e) => {
          const idx = conversations.value.findIndex(c => c.id === conv.id)
          if (idx !== -1) {
            conversations.value[idx].unread_count = (conversations.value[idx].unread_count ?? 0) + 1
            conversations.value[idx].last_message = e.body
            // Sobe para o topo
            const [item] = conversations.value.splice(idx, 1)
            conversations.value.unshift(item)
          }
        })
      _channels.push({ id: conv.id, ch })
    })
  }

  function _unsubscribeAll() {
    const echo = getEcho()
    _channels.forEach(({ id }) => echo?.leave(`conversation.${id}`))
    _channels.length = 0
  }

  function markRead(convId) {
    const idx = conversations.value.findIndex(c => c.id === convId)
    if (idx !== -1) conversations.value[idx].unread_count = 0
  }

  function reset() {
    conversations.value = []
    _unsubscribeAll()
  }

  return { conversations, loading, totalUnread, fetchConversations, markRead, reset }
})
