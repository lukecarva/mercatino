<script setup>
import { useQuery } from '@tanstack/vue-query'
import { RouterLink } from 'vue-router'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import { formatCurrency, formatDate } from '@/lib/formatters'
import api from '@/lib/api'

const { data: orders, isLoading } = useQuery({
  queryKey: ['account-orders'],
  queryFn: () => api.get('/orders').then(r => r.data.data).catch(() => []),
})

const STATUS_BADGE = {
  awaiting_payment: { variant: 'muted',    label: 'AGUARDANDO' },
  preparing:        { variant: 'default',  label: 'EM PREPARAÇÃO' },
  shipped:          { variant: 'default',  label: 'ENVIADO' },
  delivered:        { variant: 'verified', label: 'ENTREGUE' },
  completed:        { variant: 'verified', label: 'CONCLUÍDO' },
  cancelled:        { variant: 'accent',   label: 'CANCELADO' },
  disputed:         { variant: 'accent',   label: 'EM DISPUTA' },
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Meus pedidos</h1>

    <div v-if="isLoading" class="flex flex-col gap-3">
      <AppSkeleton v-for="i in 4" :key="i" height="96px" />
    </div>

    <div v-else-if="!orders?.length" class="py-16 text-center">
      <p class="font-display text-2xl mb-4" style="color: var(--color-ink)">Nenhum pedido ainda</p>
      <RouterLink to="/buscar" class="text-sm underline" style="color: var(--color-accent)">Explorar o arquivo</RouterLink>
    </div>

    <div v-else class="flex flex-col gap-3">
      <RouterLink
        v-for="order in orders"
        :key="order.code"
        :to="{ name: 'account-order-detail', params: { code: order.code } }"
        class="border p-4 block hover:shadow-offset transition-all"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <div class="flex items-start justify-between gap-4 mb-3">
          <div>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ order.code }} · {{ formatDate(order.created_at) }}
            </p>
            <p class="text-sm mt-0.5" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
              {{ order.sub_orders?.length ?? 1 }} vendedor{{ (order.sub_orders?.length ?? 1) !== 1 ? 'es' : '' }}
            </p>
          </div>
          <div class="flex items-center gap-3 flex-wrap justify-end">
            <AppBadge :variant="STATUS_BADGE[order.sub_orders?.[0]?.status ?? 'preparing']?.variant ?? 'default'">
              {{ STATUS_BADGE[order.sub_orders?.[0]?.status ?? 'preparing']?.label ?? 'PROCESSANDO' }}
            </AppBadge>
            <p class="font-display text-lg" style="color: var(--color-accent)">{{ formatCurrency(order.total) }}</p>
          </div>
        </div>

        <!-- Miniaturas dos itens -->
        <div class="flex gap-2">
          <div
            v-for="item in order.sub_orders?.flatMap(s => s.items).slice(0, 4)"
            :key="item.id"
            class="w-12 h-14 shrink-0 overflow-hidden"
            style="background-color: var(--color-hairline); border-radius: var(--radius)"
          >
            <img v-if="item.product?.cover_image" :src="item.product.cover_image" :alt="item.title_snapshot" class="w-full h-full object-cover" />
          </div>
        </div>
      </RouterLink>
    </div>
  </div>
</template>
