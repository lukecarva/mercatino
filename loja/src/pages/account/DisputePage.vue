<script setup>
import { ref, computed } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import { formatDate, formatRelativeDate } from '@/lib/formatters'
import api from '@/lib/api'

const route = useRoute()
const ui    = useUiStore()
const auth  = useAuthStore()
const qc    = useQueryClient()

const disputeId = computed(() => route.params.id)

const { data: dispute, isLoading, isError } = useQuery({
  queryKey: computed(() => ['dispute', disputeId.value]),
  queryFn: () => api.get(`/disputes/${disputeId.value}`).then(r => r.data.data),
})

const STATUS_BADGE = {
  open:       { variant: 'accent',   label: 'ABERTA'       },
  in_review:  { variant: 'default',  label: 'EM ANÁLISE'   },
  resolved:   { variant: 'verified', label: 'RESOLVIDA'     },
  rejected:   { variant: 'muted',    label: 'ENCERRADA'     },
}

// Enviar mensagem na disputa
const messageText = ref('')
const sendingMsg  = ref(false)

async function sendMessage() {
  if (!messageText.value.trim()) return
  sendingMsg.value = true
  try {
    await api.post(`/disputes/${disputeId.value}/messages`, { body: messageText.value.trim() })
    messageText.value = ''
    await qc.invalidateQueries({ queryKey: ['dispute', disputeId.value] })
    ui.toastSuccess('Mensagem enviada.')
  } catch {
    ui.toastError('Erro ao enviar mensagem.')
  } finally {
    sendingMsg.value = false
  }
}

// Upload de evidência
const uploadingEvidence = ref(false)

async function uploadEvidence(e) {
  const file = e.target.files?.[0]
  if (!file) return
  uploadingEvidence.value = true
  try {
    const form = new FormData()
    form.append('file', file)
    form.append('dispute_id', disputeId.value)
    await api.post('/disputes/evidence', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    ui.toastSuccess('Evidência enviada!')
    await qc.invalidateQueries({ queryKey: ['dispute', disputeId.value] })
  } catch {
    ui.toastError('Erro ao enviar evidência.')
  } finally {
    uploadingEvidence.value = false
  }
}

// Confirmar recebimento (encerra disputa)
const confirming = ref(false)
async function confirmReceipt() {
  confirming.value = true
  try {
    await api.post(`/sub-orders/${dispute.value?.sub_order_id}/confirm-receipt`)
    ui.toastSuccess('Recebimento confirmado. Disputa encerrada.')
    await qc.invalidateQueries({ queryKey: ['dispute', disputeId.value] })
  } catch {
    ui.toastError('Não foi possível confirmar.')
  } finally {
    confirming.value = false
  }
}
</script>

<template>
  <div v-if="isLoading" class="flex flex-col gap-4 max-w-2xl">
    <AppSkeleton height="32px" width="40%" />
    <AppSkeleton height="100px" />
    <AppSkeleton height="200px" />
  </div>

  <div v-else-if="isError" class="py-12 text-center">
    <p class="font-display text-2xl mb-4" style="color: var(--color-ink)">Disputa não encontrada</p>
    <RouterLink :to="{ name: 'account-orders' }" class="text-sm underline" style="color: var(--color-accent)">
      Ver pedidos
    </RouterLink>
  </div>

  <div v-else-if="dispute" class="flex flex-col gap-6 max-w-2xl">

    <!-- Cabeçalho -->
    <div class="flex items-start justify-between gap-4">
      <div>
        <RouterLink :to="{ name: 'account-order-detail', params: { code: dispute.order_code } }" class="text-sm hover:underline" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          ← Pedido {{ dispute.order_code }}
        </RouterLink>
        <h1 class="font-display text-3xl mt-2" style="color: var(--color-ink)">Disputa #{{ dispute.id }}</h1>
        <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          Aberta {{ formatRelativeDate(dispute.created_at) }}
        </p>
      </div>
      <AppBadge :variant="STATUS_BADGE[dispute.status]?.variant ?? 'default'">
        {{ STATUS_BADGE[dispute.status]?.label ?? dispute.status }}
      </AppBadge>
    </div>

    <!-- Resumo do motivo -->
    <div class="border p-4" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
      <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Motivo da disputa</p>
      <p class="text-sm leading-relaxed" style="color: var(--color-ink); font-family: var(--font-ui)">{{ dispute.reason }}</p>
      <p v-if="dispute.description" class="text-sm leading-relaxed mt-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ dispute.description }}</p>
    </div>

    <!-- Resolução (se concluída) -->
    <div
      v-if="dispute.resolution && dispute.status === 'resolved'"
      class="border p-4"
      style="border-color: var(--color-verified); border-radius: var(--radius); background-color: var(--color-surface)"
    >
      <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-verified); font-family: var(--font-ui)">✓ Resolução</p>
      <p class="text-sm leading-relaxed" style="color: var(--color-ink); font-family: var(--font-ui)">{{ dispute.resolution }}</p>
    </div>

    <!-- Timeline de mensagens -->
    <div>
      <h2 class="font-display text-xl mb-4" style="color: var(--color-ink)">Histórico</h2>

      <div class="flex flex-col gap-3">
        <div
          v-for="msg in dispute.messages"
          :key="msg.id"
          class="flex gap-3"
          :class="msg.sender_id === auth.user?.id ? 'flex-row-reverse' : ''"
        >
          <!-- Avatar -->
          <div
            class="w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold"
            :style="msg.is_support
              ? 'background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
              : 'background-color: var(--color-hairline); color: var(--color-ink); border-radius: var(--radius)'"
            style="font-family: var(--font-display)"
          >
            {{ msg.is_support ? 'O' : msg.sender?.name?.[0] ?? '?' }}
          </div>

          <div class="flex-1">
            <div class="flex items-baseline gap-2 mb-1" :class="msg.sender_id === auth.user?.id ? 'justify-end' : ''">
              <span class="text-xs font-semibold" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                {{ msg.is_support ? 'Suporte Mercatino' : msg.sender?.name }}
              </span>
              <span class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
                {{ formatDate(msg.created_at) }}
              </span>
            </div>

            <!-- Texto -->
            <div
              class="inline-block px-3 py-2 text-sm max-w-sm leading-relaxed"
              :style="msg.sender_id === auth.user?.id
                ? 'background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
                : msg.is_support
                  ? 'background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius)'
                  : 'background-color: var(--color-surface); border: 1px solid var(--color-hairline); border-radius: var(--radius); color: var(--color-ink)'"
              style="font-family: var(--font-ui)"
            >
              {{ msg.body }}
            </div>

            <!-- Evidência (imagem) -->
            <div v-if="msg.attachment_url" class="mt-2">
              <img
                :src="msg.attachment_url"
                alt="Evidência"
                class="max-w-xs rounded border"
                style="border-color: var(--color-hairline)"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ações (só se disputa aberta ou em análise) -->
    <div
      v-if="['open', 'in_review'].includes(dispute.status)"
      class="border p-4 flex flex-col gap-3"
      style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
    >
      <h3 class="font-display text-lg" style="color: var(--color-ink)">Adicionar resposta</h3>

      <!-- Enviar mensagem -->
      <textarea
        v-model="messageText"
        rows="3"
        placeholder="Descreva o problema, forneça detalhes adicionais..."
        class="w-full px-3 py-2 text-sm border outline-none resize-none"
        style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
      />

      <div class="flex items-center gap-3 flex-wrap">
        <AppButton variant="primary" size="sm" :loading="sendingMsg" @click="sendMessage">
          Enviar mensagem
        </AppButton>

        <!-- Upload de evidência -->
        <label class="cursor-pointer">
          <span
            class="text-sm px-3 py-1.5 border transition-all hover:shadow-offset inline-block"
            style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
          >
            {{ uploadingEvidence ? 'Enviando...' : '+ Enviar evidência (foto)' }}
          </span>
          <input type="file" accept="image/*" class="sr-only" @change="uploadEvidence" />
        </label>

        <!-- Confirmar recebimento (encerra disputando) -->
        <AppButton
          variant="secondary"
          size="sm"
          :loading="confirming"
          @click="confirmReceipt"
        >
          ✓ Recebi — encerrar disputa
        </AppButton>
      </div>
    </div>
  </div>
</template>
