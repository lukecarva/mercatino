<script setup>
import { useQuery } from '@tanstack/vue-query'
import { RouterLink } from 'vue-router'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import PlanBadge from '@/components/seller/PlanBadge.vue'
import BoostCreditsBar from '@/components/seller/BoostCreditsBar.vue'
import { usePlanStore } from '@/stores/plan'
import { useAuthStore } from '@/stores/auth'
import { formatCurrency } from '@/lib/formatters'
import api from '@/lib/api'

const plan = usePlanStore()
const auth = useAuthStore()

const { data: metrics, isLoading } = useQuery({
  queryKey: ['seller-metrics'],
  queryFn: () => api.get('/seller/metrics').then(r => r.data.data).catch(() => null),
})

const METRICS = [
  { key: 'gmv_month',       label: 'Faturamento (30d)',  format: 'currency', icon: '₿' },
  { key: 'orders_month',    label: 'Pedidos (30d)',      format: 'number',   icon: '◻' },
  { key: 'views_month',     label: 'Visitas (30d)',      format: 'number',   icon: '◉' },
  { key: 'conversion_rate', label: 'Conversão',          format: 'percent',  icon: '↗' },
]

function fmt(key, val) {
  if (val == null) return '—'
  const m = METRICS.find(m => m.key === key)
  if (m?.format === 'currency')  return formatCurrency(val)
  if (m?.format === 'percent')   return (val * 100).toFixed(1) + '%'
  return val.toLocaleString('pt-BR')
}
</script>

<template>
  <div class="flex flex-col gap-8">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
      <h1 class="font-display text-3xl" style="color: var(--color-ink)">Dashboard</h1>
      <div class="flex items-center gap-3 flex-wrap">
        <RouterLink
          :to="{ name: 'store', params: { slug: auth.user?.seller_profile?.slug ?? '' } }"
          class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-4 py-2 text-sm border hover:shadow-offset transition-all"
          style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
        >
          ↗ Ver meu perfil
        </RouterLink>
        <PlanBadge :slug="plan.currentPlanSlug" />
      </div>
    </div>

    <!-- Alerta de upgrade quando próximo do limite -->
    <div
      v-if="plan.listingsAtLimit"
      class="p-4 border text-sm flex items-center justify-between gap-4"
      style="border-color: var(--color-accent); border-radius: var(--radius); background-color: var(--color-surface); font-family: var(--font-ui)"
    >
      <p style="color: var(--color-ink)">
        Você atingiu o limite de <strong>{{ plan.maxActiveListings }} anúncios</strong> do plano {{ plan.currentPlanSlug }}.
        Faça upgrade para publicar mais peças.
      </p>
      <RouterLink
        :to="{ name: 'seller-plan' }"
        class="shrink-0 text-xs px-3 py-1.5 font-medium hover:shadow-offset transition-all"
        style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius)"
      >
        Ver planos →
      </RouterLink>
    </div>

    <!-- Cards de métricas -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
      <div
        v-for="m in METRICS"
        :key="m.key"
        class="border p-4"
        style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
      >
        <p class="text-xs mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ m.label }}</p>
        <AppSkeleton v-if="isLoading" height="28px" width="70%" />
        <p v-else class="font-display text-2xl" style="color: var(--color-ink)">
          {{ fmt(m.key, metrics?.[m.key]) }}
        </p>
      </div>
    </div>

    <!-- Destaques (boosts) -->
    <BoostCreditsBar />

    <!-- Uso de anúncios -->
    <div
      class="border p-4"
      style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
    >
      <div class="flex items-center justify-between mb-3">
        <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">Anúncios ativos</p>
        <RouterLink :to="{ name: 'seller-listings' }" class="text-xs underline" style="color: var(--color-accent); font-family: var(--font-ui)">
          Gerenciar
        </RouterLink>
      </div>
      <div class="flex items-center gap-3">
        <div class="flex-1 h-2 overflow-hidden" style="background-color: var(--color-hairline); border-radius: 9999px">
          <div
            class="h-full transition-all"
            :style="`
              width: ${plan.isUnlimitedListings ? 30 : Math.min(100, (plan.listingsUsed / plan.listingsLimit) * 100)}%;
              background-color: ${plan.listingsAtLimit ? 'var(--color-accent)' : 'var(--color-verified)'};
              border-radius: 9999px
            `"
          />
        </div>
        <span class="text-xs shrink-0" style="font-family: var(--font-mono); color: var(--color-ink-muted)">
          {{ plan.listingsUsed }}{{ plan.isUnlimitedListings ? '' : ` / ${plan.listingsLimit}` }}
        </span>
      </div>
    </div>

    <!-- Ações rápidas -->
    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
      <RouterLink
        :to="{ name: 'seller-listing-new' }"
        class="border p-4 text-center hover:shadow-offset transition-all"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <p class="text-2xl mb-1">+</p>
        <p class="text-sm font-medium" style="color: var(--color-ink); font-family: var(--font-ui)">Novo anúncio</p>
      </RouterLink>
      <RouterLink
        :to="{ name: 'seller-orders' }"
        class="border p-4 text-center hover:shadow-offset transition-all"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <p class="text-2xl mb-1">◻</p>
        <p class="text-sm font-medium" style="color: var(--color-ink); font-family: var(--font-ui)">Pedidos pendentes</p>
        <p v-if="metrics?.pending_orders" class="text-xs mt-0.5" style="color: var(--color-accent); font-family: var(--font-mono)">
          {{ metrics.pending_orders }} pendente{{ metrics.pending_orders !== 1 ? 's' : '' }}
        </p>
      </RouterLink>
      <RouterLink
        :to="{ name: 'seller-finances' }"
        class="border p-4 text-center hover:shadow-offset transition-all"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <p class="text-2xl mb-1">₿</p>
        <p class="text-sm font-medium" style="color: var(--color-ink); font-family: var(--font-ui)">Financeiro</p>
        <p v-if="metrics?.available_balance" class="text-xs mt-0.5" style="color: var(--color-verified); font-family: var(--font-mono)">
          {{ formatCurrency(metrics.available_balance) }} disp.
        </p>
      </RouterLink>
    </div>
  </div>
</template>
