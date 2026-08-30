<script setup>
import { ref, computed, watch, nextTick, onUnmounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import { getEcho } from '@/lib/echo'
import api from '@/lib/api'

const ui   = useUiStore()
const auth = useAuthStore()

const popup    = computed(() => ui.chatPopup)
const msgText  = ref('')
const threadEl = ref(null)

const messages        = ref([])
const sending         = ref(false)
const conversationId  = ref(null)
let   channel         = null

function scrollBottom() {
  nextTick(() => {
    if (threadEl.value) threadEl.value.scrollTop = threadEl.value.scrollHeight
  })
}

watch(() => popup.value.open, (open) => {
  if (!open) {
    resetState()
  } else {
    scrollBottom()
  }
})

watch(messages, scrollBottom, { deep: true })

function resetState() {
  messages.value       = []
  conversationId.value = null
  msgText.value        = ''
  stopListening()
}

function startListening(id) {
  const echo = getEcho()
  if (!echo || !id) return
  channel = echo.private(`conversation.${id}`)
    .listen('.message.sent', (e) => {
      if (e.sender_id !== auth.user?.id) {
        messages.value.push(e)
      }
    })
}

function stopListening() {
  if (channel && conversationId.value) {
    getEcho()?.leave(`conversation.${conversationId.value}`)
    channel = null
  }
}

onUnmounted(stopListening)

async function send() {
  const text = msgText.value.trim()
  if (!text || sending.value) return

  sending.value = true
  msgText.value = ''

  try {
    if (!conversationId.value) {
      // Criar ou encontrar conversa e enviar primeira mensagem
      const { data } = await api.post('/conversations', {
        seller_id:  popup.value.withUser?.id,
        product_id: popup.value.product?.id ?? null,
        message:    text,
      })
      conversationId.value = data.data?.id
      if (data.first_message) {
        messages.value = [data.first_message]
      }
      startListening(conversationId.value)
    } else {
      // Mensagem otimista
      const tempId  = `temp_${Date.now()}`
      const tempMsg = {
        id:         tempId,
        body:       text,
        sender_id:  auth.user?.id,
        sending:    true,
        created_at: new Date().toISOString(),
      }
      messages.value.push(tempMsg)

      try {
        const { data } = await api.post(`/conversations/${conversationId.value}/messages`, { body: text })
        const idx = messages.value.findIndex(m => m.id === tempId)
        if (idx !== -1) messages.value.splice(idx, 1, data.data)
      } catch (err) {
        messages.value = messages.value.filter(m => m.id !== tempId)
        const msg = err.response?.data?.message
        if (msg) ui.toastError(msg)
      }
    }
  } catch (err) {
    const msg = err.response?.data?.message
    if (msg) ui.toastError(msg)
    // Restaurar texto se falhou antes de enviar
    msgText.value = text
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <Teleport to="body">
    <Transition name="popup">
      <div
        v-if="popup.open"
        class="fixed z-50"
        style="bottom: 84px; right: 20px; width: 316px"
      >
        <div
          class="flex flex-col overflow-hidden"
          style="border: 1px solid var(--color-hairline); border-radius: var(--radius); box-shadow: 5px 5px 0 var(--color-ink); background: var(--color-surface)"
        >

          <!-- Header -->
          <div
            class="flex items-center gap-2 px-3 py-2.5 cursor-pointer select-none"
            style="background: var(--color-ink)"
            @click="ui.toggleChatMinimize()"
          >
            <div
              class="w-7 h-7 shrink-0 flex items-center justify-center text-xs font-bold"
              style="background: var(--color-accent); border-radius: var(--radius); color: var(--color-paper); font-family: var(--font-display)"
            >
              {{ popup.withUser?.name?.[0] ?? '?' }}
            </div>
            <div class="flex-1 min-w-0">
              <RouterLink
                v-if="popup.withUser?.slug"
                :to="{ name: 'store', params: { slug: popup.withUser.slug } }"
                class="text-sm font-semibold leading-tight truncate block hover:underline"
                style="color: var(--color-paper); font-family: var(--font-ui)"
                @click.stop
              >{{ popup.withUser?.name }}</RouterLink>
              <p v-else class="text-sm font-semibold leading-tight truncate" style="color: var(--color-paper); font-family: var(--font-ui)">
                {{ popup.withUser?.name }}
              </p>
              <p v-if="popup.product" class="text-xs truncate" style="color: rgba(251,250,246,0.55); font-family: var(--font-ui)">
                {{ popup.product.title }}
              </p>
            </div>
            <button
              class="text-xs w-6 h-6 flex items-center justify-center shrink-0 hover:opacity-75"
              style="color: rgba(251,250,246,0.7)"
              @click.stop="ui.toggleChatMinimize()"
            >
              {{ popup.minimized ? '▲' : '▼' }}
            </button>
            <button
              class="text-xs w-6 h-6 flex items-center justify-center shrink-0 hover:opacity-75"
              style="color: rgba(251,250,246,0.7)"
              @click.stop="ui.closeChat()"
            >
              ✕
            </button>
          </div>

          <template v-if="!popup.minimized">

            <!-- Produto referência -->
            <RouterLink
              v-if="popup.product"
              :to="popup.product.slug
                ? { name: 'product', params: { slug: popup.product.slug } }
                : { name: 'home' }"
              class="flex items-center gap-2 px-3 py-2 transition-opacity hover:opacity-75"
              style="background: var(--color-paper); border-bottom: 1px solid var(--color-hairline); text-decoration: none"
            >
              <img
                v-if="popup.product.cover_image"
                :src="popup.product.cover_image"
                class="w-7 h-9 object-cover shrink-0"
                style="border-radius: var(--radius)"
              />
              <div class="flex-1 min-w-0">
                <p class="text-xs truncate" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                  {{ popup.product.title }}
                </p>
                <p class="text-xs mt-0.5" style="color: var(--color-accent); font-family: var(--font-ui)">Ver peça ↗</p>
              </div>
            </RouterLink>

            <!-- Thread de mensagens -->
            <div
              ref="threadEl"
              class="flex flex-col gap-2 p-3 overflow-y-auto"
              style="height: 256px; background: var(--color-paper)"
            >
              <div v-if="!messages.length" class="h-full flex items-center justify-center">
                <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                  Comece a conversa
                </p>
              </div>

              <div
                v-for="msg in messages"
                :key="msg.id"
                class="flex"
                :class="msg.sender_id === auth.user?.id ? 'justify-end' : 'justify-start'"
              >
                <div
                  class="px-3 py-1.5 leading-relaxed"
                  style="max-width: 82%; font-family: var(--font-ui); font-size: 13px; border-radius: var(--radius)"
                  :style="msg.sender_id === auth.user?.id
                    ? 'background: var(--color-ink); color: var(--color-paper)'
                    : 'background: var(--color-surface); border: 1px solid var(--color-hairline); color: var(--color-ink)'"
                  :class="msg.sending ? 'opacity-50' : ''"
                >
                  {{ msg.body }}
                </div>
              </div>
            </div>

            <!-- Input -->
            <div
              class="flex items-center gap-2 px-3 py-2"
              style="border-top: 1px solid var(--color-hairline); background: var(--color-surface)"
            >
              <input
                v-model="msgText"
                type="text"
                placeholder="Escreva uma mensagem..."
                class="flex-1 px-3 py-2 text-sm border outline-none"
                style="border-color: var(--color-hairline); border-radius: var(--radius); background: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink); font-size: 13px; min-width: 0"
                :disabled="sending"
                @keydown.enter.prevent="send"
              />
              <button
                class="px-3 py-2 text-sm font-bold shrink-0 transition-opacity"
                :class="sending ? 'opacity-50 cursor-not-allowed' : 'hover:opacity-80'"
                style="background: var(--color-accent); color: var(--color-paper); border-radius: var(--radius)"
                :disabled="sending"
                @click="send"
              >
                →
              </button>
            </div>

          </template>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.popup-enter-active, .popup-leave-active { transition: all 180ms ease; }
.popup-enter-from, .popup-leave-to { opacity: 0; transform: translateY(12px) scale(0.97); }
</style>
