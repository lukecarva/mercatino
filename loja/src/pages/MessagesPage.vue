<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ConversationList from '@/components/chat/ConversationList.vue'
import MessageThread from '@/components/chat/MessageThread.vue'
import { useAuthStore } from '@/stores/auth'
import { useNotificationsStore } from '@/stores/notifications'
import { useChatStore } from '@/stores/chat'
import api from '@/lib/api'

const route  = useRoute()
const router = useRouter()
const auth      = useAuthStore()
const notif     = useNotificationsStore()
const chatStore = useChatStore()

const conversations  = ref([])
const loadingConvs   = ref(true)
const activeConv     = ref(null)

// No mobile, mostramos ou a lista ou o thread
const mobileView = ref('list') // 'list' | 'thread'

onMounted(async () => {
  try {
    const data = await api.get('/conversations').then(r => r.data).catch(() => ({ data: [] }))
    conversations.value = data.data ?? []

    // Abre a conversa da querystring se houver (?conversation=123)
    const qId = route.query.conversation
    if (qId) {
      const found = conversations.value.find(c => c.id === Number(qId))
      if (found) selectConversation(found)
    } else if (conversations.value.length) {
      // Desktop: abre a primeira por padrão
      if (window.innerWidth >= 768) selectConversation(conversations.value[0])
    }
  } finally {
    loadingConvs.value = false
  }

  // Inicia realtime de notificações
  if (auth.user) notif.listenRealtime(auth.user.id)
})

function selectConversation(conv) {
  activeConv.value  = conv
  mobileView.value  = 'thread'
  // Atualiza URL sem recarregar
  router.replace({ query: { conversation: conv.id } })
  // Zera o contador de não-lidos localmente e no store global
  const idx = conversations.value.findIndex(c => c.id === conv.id)
  if (idx !== -1) conversations.value[idx].unread_count = 0
  chatStore.markRead(conv.id)
}

function backToList() {
  mobileView.value = 'list'
  activeConv.value  = null
  router.replace({ query: {} })
}
</script>

<template>
  <div class="max-w-[1440px] mx-auto px-4 md:px-8 py-6">

    <!-- Botão voltar -->
    <button
      class="flex items-center gap-1 text-sm mb-4 hover:underline"
      style="color: var(--color-ink-muted); font-family: var(--font-ui)"
      @click="router.back()"
    >
      ← Voltar
    </button>

    <div
      class="border overflow-hidden"
      style="border-color: var(--color-hairline); border-radius: var(--radius); height: calc(100dvh - 160px)"
    >
      <div class="flex h-full">

        <!-- Coluna esquerda: lista de conversas (desktop sempre visível, mobile só em 'list') -->
        <div
          class="border-r flex flex-col"
          :class="mobileView === 'list' ? 'flex' : 'hidden md:flex'"
          style="width: 300px; border-color: var(--color-hairline); flex-shrink: 0"
        >
          <ConversationList
            :conversations="conversations"
            :active-id="activeConv?.id"
            :loading="loadingConvs"
            @select="selectConversation"
          />
        </div>

        <!-- Coluna direita: thread de mensagens -->
        <div
          class="flex-1 min-w-0 flex flex-col"
          :class="mobileView === 'thread' ? 'flex' : 'hidden md:flex'"
        >
          <!-- Botão voltar (mobile) -->
          <div v-if="mobileView === 'thread'" class="md:hidden px-4 py-2 hairline-b">
            <button class="text-sm hover:underline" style="color: var(--color-accent); font-family: var(--font-ui)" @click="backToList">
              ← Conversas
            </button>
          </div>

          <!-- Thread ativa -->
          <MessageThread
            v-if="activeConv"
            :conversation="activeConv"
            class="flex-1 min-h-0"
          />

          <!-- Estado vazio (desktop sem conversa selecionada) -->
          <div v-else class="flex-1 flex items-center justify-center">
            <div class="text-center">
              <p class="font-mono text-xs tracking-widest uppercase mb-3" style="color: var(--color-ink-muted)">MENSAGENS</p>
              <p class="font-display text-2xl mb-2" style="color: var(--color-ink)">Selecione uma conversa</p>
              <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                Ou inicie uma conversa na página de uma peça.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
