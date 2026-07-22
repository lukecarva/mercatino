<script setup>
import { ref } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import { useUiStore } from '@/stores/ui'
import { formatCurrency, formatDate } from '@/lib/formatters'
import api from '@/lib/api'

const ui = useUiStore()
const qc = useQueryClient()

const statusFilter = ref('preparing')

const STATUS_TABS = [
  { value: 'preparing', label: 'Preparar' },
  { value: 'shipped',   label: 'Enviados' },
  { value: 'delivered', label: 'Entregues' },
  { value: 'completed', label: 'Concluídos' },
  { value: 'all',       label: 'Todos' },
]

const STATUS_BADGE = {
  awaiting_payment: { variant: 'muted',    label: 'AGUARDANDO' },
  preparing:        { variant: 'default',  label: 'PREPARAR' },
  shipped:          { variant: 'default',  label: 'ENVIADO' },
  delivered:        { variant: 'verified', label: 'ENTREGUE' },
  completed:        { variant: 'verified', label: 'CONCLUÍDO' },
  cancelled:        { variant: 'accent',   label: 'CANCELADO' },
}

const { data: orders, isLoading } = useQuery({
  queryKey: ['seller-orders', statusFilter],
  queryFn: () => api.get('/seller/orders', {
    params: statusFilter.value !== 'all' ? { status: statusFilter.value } : {},
  }).then(r => r.data.data).catch(() => []),
})

// Modal de envio de etiqueta
const shippingSubOrder = ref(null)
const trackingCode = ref('')
const shippingLoading = ref(false)

async function markShipped(subOrderId) {
  if (!trackingCode.value.trim()) {
    ui.toastError('Informe o código de rastreio.')
    return
  }
  shippingLoading.value = true
  try {
    await api.put(`/seller/sub-orders/${subOrderId}/ship`, {
      tracking_code: trackingCode.value.trim(),
    })
    ui.toastSuccess('Pedido marcado como enviado!')
    await qc.invalidateQueries({ queryKey: ['seller-orders'] })
    shippingSubOrder.value = null
    trackingCode.value = ''
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao registrar envio.')
  } finally {
    shippingLoading.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Pedidos</h1>

    <!-- Abas de status -->
    <div class="flex gap-1 flex-wrap">
      <button
        v-for="tab in STATUS_TABS"
        :key="tab.value"
        class="text-xs px-3 py-1.5 border transition-all"
        :style="statusFilter === tab.value
          ? 'border-color: var(--color-ink); background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
          : 'border-color: var(--color-hairline); color: var(--color-ink-muted); border-radius: var(--radius)'"
        style="font-family: var(--font-ui)"
        @click="statusFilter = tab.value"
      >
        {{ tab.label }}
      </button>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="flex flex-col gap-3">
      <AppSkeleton v-for="i in 4" :key="i" height="88px" />
    </div>

    <!-- Vazio -->
    <div v-else-if="!orders?.length" class="py-16 text-center">
      <p class="font-display text-2xl mb-2" style="color: var(--color-ink)">Nenhum pedido</p>
      <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Não há pedidos com este status no momento.</p>
    </div>

    <!-- Lista -->
    <div v-else class="flex flex-col gap-3">
      <div
        v-for="order in orders"
        :key="order.id"
        class="border p-4"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <!-- Header do pedido -->
        <div class="flex items-start justify-between gap-4 mb-3">
          <div>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ order.id }} · {{ formatDate(order.created_at) }}
            </p>
            <p class="text-sm font-semibold mt-0.5" style="color: var(--color-ink); font-family: var(--font-ui)">
              {{ order.buyer?.name }}
            </p>
          </div>
          <div class="flex items-center gap-2">
            <AppBadge :variant="STATUS_BADGE[order.status]?.variant ?? 'default'">
              {{ STATUS_BADGE[order.status]?.label ?? order.status }}
            </AppBadge>
            <p class="font-display text-lg" style="color: var(--color-accent)">
              {{ formatCurrency(order.seller_amount) }}
            </p>
          </div>
        </div>

        <!-- Itens -->
        <div class="flex flex-col gap-1.5 mb-3">
          <div
            v-for="item in order.items"
            :key="item.id"
            class="flex items-center gap-3 text-sm"
          >
            <div class="w-10 h-12 shrink-0 overflow-hidden" style="background-color: var(--color-hairline); border-radius: var(--radius)">
              <img v-if="item.product?.cover_image" :src="item.product.cover_image" :alt="item.title_snapshot" class="w-full h-full object-cover" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm truncate" style="color: var(--color-ink); font-family: var(--font-ui)">{{ item.title_snapshot }}</p>
              <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ formatCurrency(item.price) }}</p>
            </div>
          </div>
        </div>

        <!-- Rastreio existente -->
        <div v-if="order.tracking_code" class="mb-3 text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          Rastreio: <strong style="color: var(--color-ink)">{{ order.tracking_code }}</strong>
        </div>

        <!-- Ações -->
        <div class="flex gap-2 pt-2 hairline-t">
          <AppButton
            v-if="order.status === 'preparing'"
            variant="primary"
            size="sm"
            @click="shippingSubOrder = order.id; trackingCode = ''"
          >
            Marcar como enviado
          </AppButton>
          <a
            v-if="order.label_url"
            :href="order.label_url"
            target="_blank"
            class="text-xs px-3 py-1.5 border hover:shadow-offset transition-all inline-flex items-center"
            style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
          >
            ↓ Etiqueta
          </a>
        </div>
      </div>
    </div>

    <!-- Modal: registrar envio -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="shippingSubOrder" class="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div class="absolute inset-0" style="background: rgba(22,19,15,0.5)" @click="shippingSubOrder = null" />
          <div class="relative z-10 w-full max-w-sm border p-6" style="background-color: var(--color-surface); border-color: var(--color-hairline); border-radius: var(--radius); box-shadow: 6px 6px 0 var(--color-ink)">
            <h3 class="font-display text-xl mb-4" style="color: var(--color-ink)">Registrar envio</h3>
            <div class="flex flex-col gap-3">
              <div>
                <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Código de rastreio</label>
                <input
                  v-model="trackingCode"
                  type="text"
                  placeholder="Ex: BR123456789BR"
                  class="w-full px-3 py-2.5 text-sm border outline-none"
                  style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-mono); color: var(--color-ink)"
                />
              </div>
              <div class="flex gap-2">
                <AppButton variant="ghost" @click="shippingSubOrder = null">Cancelar</AppButton>
                <AppButton variant="primary" :loading="shippingLoading" @click="markShipped(shippingSubOrder)">
                  Confirmar envio
                </AppButton>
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
