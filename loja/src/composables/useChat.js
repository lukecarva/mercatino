import { ref, onUnmounted } from 'vue'
import { getEcho } from '@/lib/echo'
import api from '@/lib/api'

/**
 * Gerencia uma conversa em tempo real.
 * @param {number} conversationId
 */
export function useChat(conversationId) {
  const messages  = ref([])
  const loading   = ref(false)
  const sending   = ref(false)
  const typingUsers = ref(new Set())

  let channel = null

  async function fetchMessages() {
    loading.value = true
    try {
      const { data } = await api.get(`/conversations/${conversationId}/messages`)
      messages.value = data.data ?? []
    } finally {
      loading.value = false
    }
  }

  async function sendMessage(body, attachmentUrl = null) {
    if (!body?.trim() && !attachmentUrl) return
    sending.value = true
    // Otimista: insere antes de confirmar
    const tempId  = `temp_${Date.now()}`
    const tempMsg = { id: tempId, body, attachment_url: attachmentUrl, sending: true, created_at: new Date().toISOString() }
    messages.value.push(tempMsg)
    try {
      const { data } = await api.post(`/conversations/${conversationId}/messages`, {
        body, attachment_url: attachmentUrl,
      })
      const idx = messages.value.findIndex(m => m.id === tempId)
      if (idx !== -1) messages.value.splice(idx, 1, data.data)
    } catch (err) {
      messages.value = messages.value.filter(m => m.id !== tempId)
      throw err
    } finally {
      sending.value = false
    }
  }

  function listenRealtime(currentUserId) {
    const echo = getEcho()
    if (!echo || !conversationId) return

    channel = echo.private(`conversation.${conversationId}`)
      .listen('.message.sent', (e) => {
        // Não duplicar a própria mensagem (já inserida otimisticamente)
        if (e.message.sender_id !== currentUserId) {
          messages.value.push(e.message)
        }
      })
      .listenForWhisper('typing', (e) => {
        typingUsers.value.add(e.userId)
        setTimeout(() => typingUsers.value.delete(e.userId), 3000)
      })
  }

  function whisperTyping(userId) {
    channel?.whisper('typing', { userId })
  }

  function stopListening() {
    if (channel) {
      channel.stopListening('.message.sent')
      getEcho()?.leave(`conversation.${conversationId}`)
      channel = null
    }
  }

  onUnmounted(stopListening)

  return {
    messages, loading, sending, typingUsers,
    fetchMessages, sendMessage, listenRealtime, whisperTyping, stopListening,
  }
}
