<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { formatCurrency, formatDate, formatLotCode } from '@/lib/formatters'
import api from '@/lib/api'

const route = useRoute()
const code = computed(() => route.params.code)

const { data: order, isLoading, isError, refetch } = useQuery({
  queryKey: computed(() => ['order', code.value]),
  queryFn: () => api.get(`/orders/${code.value}`).then((r) => r.data.data),
  refetchInterval: (query) => {
    // Continua polling enquanto o pagamento não estiver confirmado.
    // No vue-query v5 o callback recebe o Query, não os dados.
    const current = query.state.data
    if (!current || current.payment_status === 'pending') return 5000
    return false
  },
})

// Demo: simula a aprovação do pagamento (só aparece no modo de demonstração).
const simulating = ref(false)
async function simulatePayment() {
  simulating.value = true
  try {
    await api.post(`/orders/${code.value}/simulate-payment`)
    await refetch()
  } finally {
    simulating.value = false
  }
}

const STATUS_STEPS = [
  { key: 'awaiting_payment', label: 'Aguardando pagamento' },
  { key: 'preparing',        label: 'Em preparação' },
  { key: 'shipped',          label: 'Enviado' },
  { key: 'delivered',        label: 'Entregue' },
  { key: 'completed',        label: 'Concluído' },
]

function stepIndex(status) {
  return STATUS_STEPS.findIndex((s) => s.key === status)
}

const paymentIcon = computed(() => {
  if (!order.value) return '⏳'
  switch (order.value.payment_status) {
    case 'paid': return '✓'
    case 'failed': return '✗'
    default: return '⏳'
  }
})
</script>

<template>
  <!-- Carregando -->
  <div v-if="isLoading" class="max-w-2xl mx-auto py-12 px-4 flex flex-col gap-4">
    <AppSkeleton height="40px" width="60%" />
    <AppSkeleton height="120px" />
    <AppSkeleton height="200px" />
  </div>

  <!-- Erro -->
  <div v-else-if="isError" class="max-w-2xl mx-auto py-20 text-center px-4">
    <p class="font-display text-3xl mb-4" style="color: var(--color-ink)">Pedido não encontrado</p>
    <RouterLink to="/" class="text-sm underline" style="color: var(--color-accent)">Voltar ao início</RouterLink>
  </div>

  <!-- Pedido -->
  <div v-else-if="order" class="max-w-2xl mx-auto py-10 px-4">

    <!-- Header de status -->
    <div class="text-center mb-10">
      <div
        class="w-16 h-16 mx-auto mb-4 flex items-center justify-center text-2xl font-bold"
        :style="order.payment_status === 'paid'
          ? 'background-color: var(--color-verified); color: var(--color-paper); border-radius: 50%'
          : order.payment_status === 'failed'
            ? 'background-color: var(--color-accent); color: var(--color-paper); border-radius: 50%'
            : 'background-color: var(--color-hairline); color: var(--color-ink); border-radius: 50%'"
      >
        {{ paymentIcon }}
      </div>

      <h1 class="font-display text-4xl mb-2" style="color: var(--color-ink)">
        <template v-if="order.payment_status === 'paid'">Pedido confirmado!</template>
        <template v-else-if="order.payment_status === 'failed'">Pagamento não aprovado</template>
        <template v-else>Aguardando pagamento</template>
      </h1>

      <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
        Pedido {{ order.code }} · {{ formatDate(order.created_at) }}
      </p>
    </div>

    <!-- Pagamento pendente: orientações -->
    <div
      v-if="order.payment_status === 'pending'"
      class="mb-8 p-4 border text-sm"
      style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface); font-family: var(--font-ui); color: var(--color-ink-muted); line-height: 1.6"
    >
      <p class="flex items-center gap-2 mb-2">
        <span class="w-2 h-2 rounded-full animate-pulse" style="background-color: var(--color-verified)" />
        Verificando pagamento automaticamente...
      </p>
      <p>Se você já realizou o pagamento, pode levar alguns minutos para confirmar.</p>

      <!-- Modo de demonstração: aprova o pagamento sem gateway real -->
      <div v-if="order.demo_mode" class="mt-4 pt-4 hairline-t">
        <p class="mb-3 text-xs" style="color: var(--color-ink-muted)">
          Ambiente de demonstração — sem pagamento real.
        </p>
        <button
          type="button"
          :disabled="simulating"
          class="inline-flex items-center px-4 py-2 text-sm font-medium hover:shadow-offset transition-all disabled:opacity-60"
          style="background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius)"
          @click="simulatePayment"
        >
          {{ simulating ? 'Aprovando…' : 'Simular pagamento aprovado' }}
        </button>
      </div>
    </div>

    <!-- Pagamento falhou -->
    <div
      v-if="order.payment_status === 'failed'"
      class="mb-8 p-4 border text-sm"
      style="border-color: var(--color-accent); border-radius: var(--radius); background-color: var(--color-surface); font-family: var(--font-ui); color: var(--color-ink)"
    >
      <p class="mb-3">Seu pagamento não foi processado. Você pode tentar novamente ou escolher outra forma de pagamento.</p>
      <RouterLink
        :to="{ name: 'checkout' }"
        class="inline-flex items-center px-4 py-2 text-sm font-medium hover:shadow-offset transition-all"
        style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius)"
      >
        Tentar novamente
      </RouterLink>
    </div>

    <!-- Sub-pedidos com linha do tempo -->
    <div class="flex flex-col gap-6 mb-8">
      <div
        v-for="sub in order.sub_orders"
        :key="sub.id"
        class="border"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <!-- Header do sub-pedido -->
        <div class="px-4 py-3 hairline-b flex items-center justify-between" style="background-color: var(--color-surface)">
          <div>
            <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">
              {{ sub.seller?.store_name }}
            </p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ sub.id }}
            </p>
          </div>
          <span
            class="text-xs px-2 py-1 font-medium"
            :style="`
              border-radius: var(--radius); font-family: var(--font-mono);
              ${sub.status === 'completed' ? 'background-color: var(--color-verified); color: var(--color-paper)' : ''}
              ${sub.status === 'shipped' ? 'background-color: var(--color-ink); color: var(--color-paper)' : ''}
              ${sub.status === 'preparing' ? 'background-color: var(--color-hairline); color: var(--color-ink)' : ''}
              ${sub.status === 'awaiting_payment' ? 'background-color: var(--color-hairline); color: var(--color-ink-muted)' : ''}
              ${sub.status === 'cancelled' ? 'background-color: var(--color-accent); color: var(--color-paper)' : ''}
            `"
          >
            {{ sub.status.replace(/_/g, ' ').toUpperCase() }}
          </span>
        </div>

        <!-- Itens do sub-pedido -->
        <div class="px-4 py-3">
          <div
            v-for="item in sub.items"
            :key="item.id"
            class="flex items-center gap-3 mb-3 last:mb-0"
          >
            <div
              class="w-14 h-16 shrink-0 overflow-hidden"
              style="background-color: var(--color-hairline); border-radius: var(--radius)"
            >
              <img
                v-if="item.image_url"
                :src="item.image_url"
                :alt="item.title"
                class="w-full h-full object-cover"
              />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm" style="color: var(--color-ink); font-family: var(--font-ui)">
                {{ item.title }}
              </p>
              <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
                {{ formatLotCode(item.product_id) }}
              </p>
            </div>
            <p class="text-sm font-semibold shrink-0" style="color: var(--color-accent); font-family: var(--font-display)">
              {{ formatCurrency(item.price_cents) }}
            </p>
          </div>
        </div>

        <!-- Linha do tempo do sub-pedido -->
        <div class="px-4 pb-4 hairline-t pt-4">
          <div class="flex items-center gap-0">
            <template v-for="(step, i) in STATUS_STEPS.slice(0, 5)" :key="step.key">
              <div
                v-if="i > 0"
                class="h-px flex-1"
                :style="stepIndex(sub.status) >= i
                  ? 'background-color: var(--color-ink)'
                  : 'background-color: var(--color-hairline)'"
              />
              <div class="flex flex-col items-center shrink-0">
                <div
                  class="w-5 h-5 rounded-full flex items-center justify-center text-xs"
                  :style="stepIndex(sub.status) >= i
                    ? 'background-color: var(--color-ink); color: var(--color-paper)'
                    : 'background-color: var(--color-hairline); color: var(--color-ink-muted)'"
                  style="font-family: var(--font-mono)"
                >
                  {{ stepIndex(sub.status) > i ? '✓' : i + 1 }}
                </div>
                <p class="text-xs mt-1 text-center max-w-12 leading-tight hidden md:block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                  {{ step.label }}
                </p>
              </div>
            </template>
          </div>
        </div>

        <!-- Rastreio -->
        <div v-if="sub.tracking_code" class="px-4 pb-4">
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Código de rastreio:
            <span class="font-semibold" style="color: var(--color-ink); font-family: var(--font-mono)">
              {{ sub.tracking_code }}
            </span>
          </p>
        </div>
      </div>
    </div>

    <!-- Resumo financeiro -->
    <div class="border p-5 mb-8" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
      <h3 class="font-display text-lg mb-4" style="color: var(--color-ink)">Resumo do pagamento</h3>
      <div class="flex flex-col gap-2 text-sm" style="font-family: var(--font-ui)">
        <div class="flex justify-between">
          <span style="color: var(--color-ink-muted)">Subtotal</span>
          <span style="color: var(--color-ink)">{{ formatCurrency(order.subtotal_cents) }}</span>
        </div>
        <div class="flex justify-between">
          <span style="color: var(--color-ink-muted)">Frete</span>
          <span style="color: var(--color-ink)">{{ formatCurrency(order.shipping_cents) }}</span>
        </div>
        <div v-if="order.discount_cents" class="flex justify-between">
          <span style="color: var(--color-verified)">Desconto</span>
          <span style="color: var(--color-verified)">−{{ formatCurrency(order.discount_cents) }}</span>
        </div>
        <div class="flex justify-between hairline-t pt-2 mt-1">
          <span class="font-semibold" style="color: var(--color-ink)">Total pago</span>
          <span class="font-display text-xl" style="color: var(--color-accent)">{{ formatCurrency(order.total_cents) }}</span>
        </div>
      </div>
    </div>

    <!-- Ações -->
    <div class="flex flex-col sm:flex-row gap-3">
      <RouterLink
        :to="{ name: 'account-orders' }"
        class="flex-1 flex items-center justify-center py-3 text-sm font-medium border hover:shadow-offset transition-all"
        style="border-color: var(--color-ink); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-ui)"
      >
        Ver meus pedidos
      </RouterLink>
      <RouterLink
        to="/buscar"
        class="flex-1 flex items-center justify-center py-3 text-sm font-medium hover:shadow-offset transition-all"
        style="background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
      >
        Continuar comprando →
      </RouterLink>
    </div>
  </div>
</template>
