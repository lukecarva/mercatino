<script setup>
import { ref, computed, watch, nextTick, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { formatRelativeDate, formatCurrency } from '@/lib/formatters'
import { useChat } from '@/composables/useChat'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import api from '@/lib/api'

const props = defineProps({
  conversation: { type: Object, required: true },
})

const auth = useAuthStore()
const ui   = useUiStore()

const { messages, loading, sending, typingUsers,
        fetchMessages, sendMessage, listenRealtime, whisperTyping } =
  useChat(props.conversation.id)

const threadEl = ref(null)
const inputVal = ref('')
const typingTimer = ref(null)

const isBuyer = computed(() => props.conversation.is_buyer)

onMounted(async () => {
  await fetchMessages()
  listenRealtime(auth.user?.id)
  scrollToBottom()
})

watch(messages, () => nextTick(scrollToBottom), { deep: true })

function scrollToBottom() {
  if (threadEl.value) threadEl.value.scrollTop = threadEl.value.scrollHeight
}

async function handleSend() {
  const text = inputVal.value.trim()
  if (!text) return
  inputVal.value = ''
  try {
    await sendMessage(text)
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao enviar mensagem.')
  }
}

function handleTyping() {
  clearTimeout(typingTimer.value)
  whisperTyping(auth.user?.id)
  typingTimer.value = setTimeout(() => {}, 2000)
}

const isMyMessage = (msg) => msg.sender_id === auth.user?.id

// Propostas
const showOfferForm = ref(false)
const offerAmount   = ref('')
const sendingOffer  = ref(false)

async function sendOffer() {
  const cents = Math.round(parseFloat(offerAmount.value.replace(',', '.')) * 100)
  if (!cents) { ui.toastError('Informe o valor da proposta.'); return }
  sendingOffer.value = true
  try {
    await api.post(`/products/${props.conversation.product?.id}/offers`, { amount: cents })
    ui.toastSuccess('Proposta enviada!')
    showOfferForm.value = false
    offerAmount.value = ''
    await fetchMessages()
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao enviar proposta.')
  } finally {
    sendingOffer.value = false
  }
}

async function respondOffer(offerId, action) {
  try {
    await api.put(`/offers/${offerId}`, { action })
    ui.toastSuccess(action === 'accept' ? 'Proposta aceita!' : 'Proposta recusada.')
    await fetchMessages()
  } catch {
    ui.toastError('Erro ao responder proposta.')
  }
}
</script>

<template>
  <div class="flex flex-col h-full">
    <!-- Header -->
    <div class="px-4 py-3 hairline-b flex items-center gap-3" style="background-color: var(--color-surface)">
      <div class="w-8 h-8 flex items-center justify-center text-sm font-bold shrink-0"
        style="background-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-display); color: var(--color-ink)">
        {{ conversation.other_party?.name?.[0] ?? '?' }}
      </div>
      <div class="min-w-0">
        <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">
          {{ conversation.other_party?.name ?? conversation.other_party?.store_name }}
        </p>
        <RouterLink
          v-if="conversation.product?.slug"
          :to="{ name: 'product', params: { slug: conversation.product.slug } }"
          class="text-xs truncate hover:underline"
          style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        >Re: {{ conversation.product.title }}</RouterLink>
        <p v-else-if="conversation.product?.title" class="text-xs truncate" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          Re: {{ conversation.product.title }}
        </p>
      </div>
    </div>

    <!-- Produto referenciado (card clicável) -->
    <RouterLink
      v-if="conversation.product?.slug"
      :to="{ name: 'product', params: { slug: conversation.product.slug } }"
      class="flex items-center gap-3 px-4 py-2.5 hairline-b transition-opacity hover:opacity-75"
      style="background: var(--color-surface); text-decoration: none"
    >
      <img
        v-if="conversation.product.cover_image"
        :src="conversation.product.cover_image"
        class="w-10 h-12 object-cover shrink-0"
        style="border-radius: var(--radius)"
      />
      <div class="min-w-0 flex-1">
        <p class="text-xs font-semibold truncate" style="color: var(--color-ink); font-family: var(--font-ui)">
          {{ conversation.product.title }}
        </p>
        <p class="text-xs mt-0.5" style="color: var(--color-accent); font-family: var(--font-ui)">Ver peça ↗</p>
      </div>
    </RouterLink>

    <!-- Thread de mensagens -->
    <div ref="threadEl" class="flex-1 overflow-y-auto px-4 py-4 flex flex-col gap-3">
      <div v-if="loading" class="flex flex-col gap-3">
        <AppSkeleton v-for="i in 5" :key="i" height="48px" :width="['60%','80%','50%','70%','65%'][i-1]" />
      </div>

      <template v-else>
        <div
          v-for="msg in messages"
          :key="msg.id"
          class="flex"
          :class="isMyMessage(msg) ? 'justify-end' : 'justify-start'"
        >
          <!-- Mensagem de oferta -->
          <div
            v-if="msg.offer"
            class="max-w-xs w-full border p-3 text-sm"
            style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
          >
            <p class="text-xs font-semibold uppercase mb-1.5" style="color: var(--color-ink-muted); font-family: var(--font-mono)">PROPOSTA</p>
            <p class="font-display text-2xl mb-1" style="color: var(--color-accent)">{{ formatCurrency(msg.offer.amount) }}</p>
            <p class="text-xs mb-3" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              STATUS: {{ msg.offer.status.toUpperCase() }}
            </p>
            <div v-if="msg.offer.status === 'pending' && !isMyMessage(msg)" class="flex gap-2">
              <AppButton variant="primary" size="sm" @click="respondOffer(msg.offer.id, 'accept')">Aceitar</AppButton>
              <AppButton variant="secondary" size="sm" @click="respondOffer(msg.offer.id, 'reject')">Recusar</AppButton>
            </div>
          </div>

          <!-- Mensagem normal -->
          <div
            v-else
            class="max-w-xs px-3 py-2 text-sm leading-relaxed"
            :style="isMyMessage(msg)
              ? 'background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
              : 'background-color: var(--color-surface); color: var(--color-ink); border: 1px solid var(--color-hairline); border-radius: var(--radius)'"
            style="font-family: var(--font-ui)"
          >
            <template v-if="msg.sending">
              <span class="opacity-60">{{ msg.body }}</span>
            </template>
            <template v-else>
              {{ msg.body }}
              <p v-if="msg.attachment_url" class="mt-1.5">
                <img :src="msg.attachment_url" alt="Anexo" class="rounded max-w-full" />
              </p>
            </template>
          </div>
        </div>

        <!-- Indicador de digitando -->
        <div v-if="typingUsers.size" class="flex justify-start">
          <div class="px-3 py-2 text-sm" style="background-color: var(--color-surface); border: 1px solid var(--color-hairline); border-radius: var(--radius); color: var(--color-ink-muted); font-family: var(--font-ui)">
            <span class="inline-flex gap-1">
              <span class="animate-bounce" style="animation-delay:0ms">•</span>
              <span class="animate-bounce" style="animation-delay:150ms">•</span>
              <span class="animate-bounce" style="animation-delay:300ms">•</span>
            </span>
          </div>
        </div>
      </template>
    </div>

    <!-- Form de proposta inline -->
    <Transition name="expand">
      <div v-if="showOfferForm" class="px-4 py-3 hairline-t" style="background-color: var(--color-surface)">
        <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Fazer proposta</p>
        <div class="flex gap-2">
          <span class="text-sm self-center" style="font-family: var(--font-display); color: var(--color-ink)">R$</span>
          <input
            v-model="offerAmount"
            type="number"
            placeholder="0,00"
            class="flex-1 px-3 py-2 text-sm border outline-none"
            style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
            @keyup.enter="sendOffer"
          />
          <AppButton variant="primary" size="sm" :loading="sendingOffer" @click="sendOffer">Enviar</AppButton>
          <AppButton variant="ghost" size="sm" @click="showOfferForm = false">✕</AppButton>
        </div>
      </div>
    </Transition>

    <!-- Input de mensagem -->
    <div class="px-4 py-3 hairline-t flex items-center gap-2" style="background-color: var(--color-surface)">
      <!-- Proposta: só exibe para compradores, desativado com tooltip "Em breve" -->
      <button
        v-if="conversation.product && isBuyer"
        disabled
        title="Em breve"
        class="text-xs px-2.5 py-1.5 border shrink-0 opacity-40 cursor-not-allowed"
        style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
      >
        ₽ Proposta
      </button>

      <input
        v-model="inputVal"
        type="text"
        placeholder="Escreva uma mensagem..."
        class="flex-1 px-3 py-2 text-sm border outline-none"
        style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
        @keyup.enter="handleSend"
        @input="handleTyping"
      />

      <AppButton
        variant="primary"
        size="sm"
        :loading="sending"
        :disabled="!inputVal.trim()"
        @click="handleSend"
      >
        →
      </AppButton>
    </div>
  </div>
</template>

<style scoped>
.expand-enter-active, .expand-leave-active { transition: all 200ms ease; overflow: hidden; }
.expand-enter-from, .expand-leave-to { max-height: 0; opacity: 0; }
.expand-enter-to, .expand-leave-from { max-height: 120px; opacity: 1; }
</style>
