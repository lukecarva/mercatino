<script setup>
import { RouterLink } from 'vue-router'
import PlanBadge from './PlanBadge.vue'

defineProps({
  feature: String,
  upgradeTo: { type: String, default: 'pro' },
  savingsPerMonth: Number,
})

const PLAN_NAMES = { pro: 'Pró', atelier: 'Atelier' }
</script>

<template>
  <div
    class="flex items-center gap-3 px-4 py-3 border text-sm"
    style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface); font-family: var(--font-ui)"
  >
    <PlanBadge :slug="upgradeTo" class="shrink-0" />
    <div class="flex-1 min-w-0">
      <p style="color: var(--color-ink)">
        <span v-if="feature">{{ feature }} está disponível no plano</span>
        <span v-else>Disponível no plano</span>
        <strong> {{ PLAN_NAMES[upgradeTo] ?? upgradeTo }}</strong>.
        <span v-if="savingsPerMonth" style="color: var(--color-verified)">
          Você economizaria R$&nbsp;{{ (savingsPerMonth / 100).toFixed(0) }}/mês.
        </span>
      </p>
    </div>
    <RouterLink
      :to="{ name: 'seller-plan' }"
      class="shrink-0 text-xs font-medium px-3 py-1.5 transition-colors hover:shadow-offset"
      style="border: 1px solid var(--color-ink); border-radius: var(--radius); color: var(--color-ink)"
    >
      Ver planos →
    </RouterLink>
  </div>
</template>
