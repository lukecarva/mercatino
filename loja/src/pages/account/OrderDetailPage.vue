<script setup>
import { computed, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import { formatCurrency, formatDate, formatLotCode } from '@/lib/formatters'
import { useUiStore } from '@/stores/ui'
import api from '@/lib/api'

const route = useRoute()
const ui    = useUiStore()
const qc    = useQueryClient()
const code  = computed(() => route.params.code)

const { data: order, isLoading, isError } = useQuery({
  queryKey: computed(() => ['order', code.value]),
  queryFn: () => api.get(`/orders/${code.value}`).then(r => r.data.data),
})

const STATUS_STEPS = [
  { key: 'awaiting_payment', label: 'Pagamento' },
  { key: 'preparing',        label: 'Preparação' },
  { key: 'shipped',          label: 'Enviado' },
  { key: 'delivered',        label: 'Entregue' },
  { key: 'completed',        label: 'Concluído' },
]

function stepIdx(status) {
  return STATUS_STEPS.findIndex(s => s.key === status)
}

// Confirmar recebimento
const confirming = ref(null)
async function confirmReceipt(subOrderId) {
  confirming.value = subOrderId
  try {
    await api.post(`/sub-orders/${subOrderId}/confirm-receipt`)
    ui.toastSuccess('Recebimento confirmado! O pagamento será liberado ao vendedor.')
    await qc.invalidateQueries({ queryKey: ['order', code.value] })
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Não foi possível confirmar.')
  } finally {
    confirming.value = null
  }
}

// Abrir disputa
const disputeSubOrderId = ref(null)
const disputeReason = ref('')
const openingDispute = ref(false)

async function openDispute() {
  if (!disputeReason.value.trim()) { ui.toastError('Descreva o motivo da disputa.'); return }
  openingDispute.value = true
  try {
    await api.post(`/sub-orders/${disputeSubOrderId.value}/dispute`, { reason: disputeReason.value })
    ui.toastSuccess('Disputa aberta. Nossa equipe entrará em contato em até 24h.')
    disputeSubOrderId.value = null
    disputeReason.value = ''
    await qc.invalidateQueries({ queryKey: ['order', code.value] })
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao abrir disputa.')
  } finally {
    openingDispute.value = false
  }
}
</script>

<template>
  <div v-if="isLoading" class="flex flex-col gap-4 max-w-2xl">
    <AppSkeleton height="32px" width="40%" />
    <AppSkeleton height="120px" />
    <AppSkeleton height="200px" />
  </div>

  <div v-else-if="isError" class="py-12 text-center">
    <p class="font-display text-2xl mb-4" style="color: var(--color-ink)">Pedido não encontrado</p>
    <RouterLink :to="{ name: 'account-orders' }" class="text-sm underline" style="color: var(--color-accent)">Ver todos os pedidos</RouterLink>
  </div>

  <div v-else-if="order" class="flex flex-col gap-6 max-w-2xl">
    <!-- Cabeçalho -->
    <div class="flex items-center gap-4">
      <RouterLink :to="{ name: 'account-orders' }" class="text-sm hover:underline" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        ← Pedidos
      </RouterLink>
      <span style="color: var(--color-hairline)">/</span>
      <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ order.code }}</p>
    </div>

    <div>
      <h1 class="font-display text-3xl mb-1" style="color: var(--color-ink)">Pedido {{ order.code }}</h1>
      <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ formatDate(order.created_at) }}</p>
    </div>

    <!-- Sub-pedidos -->
    <div
      v-for="sub in order.sub_orders"
      :key="sub.id"
      class="border"
      style="border-color: var(--color-hairline); border-radius: var(--radius)"
    >
      <!-- Header vendedor -->
      <div class="px-4 py-3 hairline-b flex items-center justify-between" style="background-color: var(--color-surface)">
        <RouterLink :to="{ name: 'store', params: { slug: sub.seller?.slug } }" class="text-sm font-semibold hover:underline" style="color: var(--color-ink); font-family: var(--font-ui)">
          {{ sub.seller?.store_name }}
        </RouterLink>
        <AppBadge :variant="sub.status === 'completed' ? 'verified' : sub.status === 'shipped' ? 'default' : 'muted'">
          {{ sub.status?.replace(/_/g, ' ').toUpperCase() }}
        </AppBadge>
      </div>

      <!-- Itens -->
      <div class="px-4 py-3">
        <div v-for="item in sub.items" :key="item.id" class="flex items-center gap-3 mb-3 last:mb-0">
          <div class="w-14 h-16 shrink-0 overflow-hidden" style="background-color: var(--color-hairline); border-radius: var(--radius)">
            <img v-if="item.product?.cover_image" :src="item.product.cover_image" :alt="item.title_snapshot" class="w-full h-full object-cover" />
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm" style="color: var(--color-ink); font-family: var(--font-ui)">{{ item.title_snapshot }}</p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ formatLotCode(item.product?.id) }}</p>
          </div>
          <p class="text-sm font-semibold shrink-0" style="color: var(--color-accent); font-family: var(--font-display)">{{ formatCurrency(item.price) }}</p>
        </div>
      </div>

      <!-- Linha do tempo -->
      <div class="px-4 py-4 hairline-t">
        <div class="flex items-center gap-0">
          <template v-for="(step, i) in STATUS_STEPS" :key="step.key">
            <div v-if="i > 0" class="flex-1 h-px" :style="stepIdx(sub.status) >= i ? 'background-color: var(--color-ink)' : 'background-color: var(--color-hairline)'" />
            <div class="flex flex-col items-center shrink-0">
              <div
                class="w-5 h-5 rounded-full flex items-center justify-center text-xs"
                :style="stepIdx(sub.status) >= i
                  ? 'background-color: var(--color-ink); color: var(--color-paper)'
                  : 'background-color: var(--color-hairline); color: var(--color-ink-muted)'"
                style="font-family: var(--font-mono)"
              >{{ stepIdx(sub.status) > i ? '✓' : i + 1 }}</div>
              <p class="text-xs mt-1 text-center max-w-12 leading-tight hidden sm:block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ step.label }}</p>
            </div>
          </template>
        </div>
      </div>

      <!-- Rastreio -->
      <div v-if="sub.tracking_code" class="px-4 pb-3 text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
        Rastreio: <strong style="color: var(--color-ink)">{{ sub.tracking_code }}</strong>
      </div>

      <!-- Ações -->
      <div class="px-4 pb-4 flex gap-2 flex-wrap">
        <AppButton
          v-if="sub.status === 'delivered'"
          variant="primary"
          size="sm"
          :loading="confirming === sub.id"
          @click="confirmReceipt(sub.id)"
        >
          ✓ Confirmar recebimento
        </AppButton>
        <AppButton
          v-if="['shipped', 'delivered'].includes(sub.status)"
          variant="secondary"
          size="sm"
          @click="disputeSubOrderId = sub.id"
        >
          Abrir disputa
        </AppButton>
      </div>
    </div>

    <!-- Resumo financeiro -->
    <div class="border p-4" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
      <div class="flex flex-col gap-1.5 text-sm" style="font-family: var(--font-ui)">
        <div class="flex justify-between"><span style="color: var(--color-ink-muted)">Subtotal</span><span style="color: var(--color-ink)">{{ formatCurrency(order.subtotal) }}</span></div>
        <div class="flex justify-between"><span style="color: var(--color-ink-muted)">Frete</span><span style="color: var(--color-ink)">{{ formatCurrency(order.shipping_total) }}</span></div>
        <div v-if="order.discount_total" class="flex justify-between"><span style="color: var(--color-verified)">Desconto</span><span style="color: var(--color-verified)">−{{ formatCurrency(order.discount_total) }}</span></div>
        <div class="flex justify-between hairline-t pt-2 mt-1"><span class="font-semibold" style="color: var(--color-ink)">Total</span><span class="font-display text-xl" style="color: var(--color-accent)">{{ formatCurrency(order.total) }}</span></div>
      </div>
    </div>

    <!-- Modal disputa -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="disputeSubOrderId" class="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div class="absolute inset-0" style="background: rgba(22,19,15,0.5)" @click="disputeSubOrderId = null" />
          <div class="relative z-10 max-w-sm w-full border p-6" style="background-color: var(--color-surface); border-color: var(--color-hairline); border-radius: var(--radius); box-shadow: 6px 6px 0 var(--color-ink)">
            <h3 class="font-display text-xl mb-4" style="color: var(--color-ink)">Abrir disputa</h3>
            <div class="flex flex-col gap-3">
              <div>
                <label class="text-xs font-semibold uppercase tracking-wider mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Motivo</label>
                <textarea v-model="disputeReason" rows="4" placeholder="Descreva o problema com o pedido..." class="w-full px-3 py-2.5 text-sm border outline-none resize-none" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)" />
              </div>
              <div class="flex gap-2">
                <AppButton variant="ghost" @click="disputeSubOrderId = null">Cancelar</AppButton>
                <AppButton variant="primary" :loading="openingDispute" @click="openDispute">Abrir disputa</AppButton>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 200ms ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
