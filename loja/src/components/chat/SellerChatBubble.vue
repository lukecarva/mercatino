<script setup>
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useChatStore } from '@/stores/chat'
import { formatRelativeDate } from '@/lib/formatters'
import MessageThread from '@/components/chat/MessageThread.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'

const auth      = useAuthStore()
const chatStore = useChatStore()

const isSeller = computed(() => auth.isSeller)

const isOpen     = ref(false)
const activeConv = ref(null)

function toggle() {
  isOpen.value = !isOpen.value
}

function selectConv(conv) {
  activeConv.value = conv
  chatStore.markRead(conv.id)
}

function backToList() {
  activeConv.value = null
}
</script>

<template>
  <template v-if="isSeller">
    <!-- Botão flutuante -->
    <div class="fixed z-40" style="bottom: 20px; right: 20px">
      <button
        class="relative w-12 h-12 flex items-center justify-center transition-transform hover:scale-105 active:scale-95"
        style="background: var(--color-ink); color: var(--color-paper); border-radius: 9999px; box-shadow: 3px 3px 0 var(--color-accent)"
        title="Mensagens da loja"
        @click="toggle"
      >
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
        <span
          v-if="chatStore.totalUnread > 0"
          class="absolute -top-1 -right-1 min-w-5 h-5 px-1 flex items-center justify-center text-xs font-bold"
          style="background: var(--color-accent); color: var(--color-paper); border-radius: 9999px; font-family: var(--font-mono)"
        >{{ chatStore.totalUnread > 9 ? '9+' : chatStore.totalUnread }}</span>
      </button>
    </div>

    <!-- Popup -->
    <Teleport to="body">
      <Transition name="seller-popup">
        <div v-if="isOpen" class="fixed z-50" style="bottom: 84px; right: 20px; width: 340px">
          <div
            class="flex flex-col overflow-hidden"
            style="border: 1px solid var(--color-hairline); border-radius: var(--radius); box-shadow: 5px 5px 0 var(--color-ink); background: var(--color-surface); height: 460px"
          >
            <!-- Header -->
            <div class="flex items-center justify-between px-3 py-2.5 shrink-0" style="background: var(--color-ink)">
              <div class="flex items-center gap-2">
                <button
                  v-if="activeConv"
                  class="text-sm hover:opacity-75"
                  style="color: var(--color-paper)"
                  @click="backToList"
                >←</button>
                <p class="text-sm font-semibold truncate" style="color: var(--color-paper); font-family: var(--font-ui)">
                  {{ activeConv ? activeConv.other_party?.name : 'Mensagens' }}
                </p>
              </div>
              <button
                class="text-xs w-6 h-6 flex items-center justify-center hover:opacity-75 shrink-0"
                style="color: rgba(251,250,246,0.7)"
                @click="isOpen = false"
              >✕</button>
            </div>

            <!-- Conteúdo -->
            <div class="flex-1 min-h-0 overflow-hidden">
              <!-- Thread ativa -->
              <MessageThread
                v-if="activeConv"
                :conversation="activeConv"
                class="h-full"
              />

              <!-- Lista de conversas -->
              <div v-else class="h-full overflow-y-auto">
                <div v-if="chatStore.loading" class="flex flex-col gap-2 p-3">
                  <AppSkeleton v-for="i in 4" :key="i" height="56px" />
                </div>

                <div
                  v-else-if="!chatStore.conversations.length"
                  class="h-full flex items-center justify-center p-6 text-center"
                >
                  <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                    Nenhuma conversa ainda.
                  </p>
                </div>

                <button
                  v-else
                  v-for="conv in chatStore.conversations"
                  :key="conv.id"
                  class="w-full text-left flex items-center gap-3 px-3 py-3 hairline-b transition-colors hover:bg-surface"
                  @click="selectConv(conv)"
                >
                  <div
                    class="w-9 h-9 shrink-0 flex items-center justify-center text-sm font-bold"
                    style="background-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-display)"
                  >{{ conv.other_party?.name?.[0] ?? '?' }}</div>

                  <div class="flex-1 min-w-0">
                    <div class="flex items-baseline justify-between gap-1">
                      <p
                        class="text-sm truncate"
                        :class="conv.unread_count ? 'font-semibold' : ''"
                        style="color: var(--color-ink); font-family: var(--font-ui)"
                      >{{ conv.other_party?.name }}</p>
                      <p class="text-xs shrink-0" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
                        {{ formatRelativeDate(conv.last_message_at) }}
                      </p>
                    </div>
                    <div class="flex items-center gap-1">
                      <p class="text-xs truncate flex-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                        {{ conv.last_message ?? conv.product?.title ?? '' }}
                      </p>
                      <span
                        v-if="conv.unread_count"
                        class="shrink-0 min-w-4 h-4 px-1 flex items-center justify-center text-xs font-bold"
                        style="background-color: var(--color-accent); color: var(--color-paper); border-radius: 9999px; font-family: var(--font-mono)"
                      >{{ conv.unread_count > 9 ? '9+' : conv.unread_count }}</span>
                    </div>
                  </div>
                </button>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </template>
</template>

<style scoped>
.seller-popup-enter-active, .seller-popup-leave-active { transition: all 180ms ease; }
.seller-popup-enter-from, .seller-popup-leave-to { opacity: 0; transform: translateY(12px) scale(0.97); }
</style>
