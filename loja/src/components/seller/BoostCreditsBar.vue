<script setup>
import { RouterLink } from 'vue-router'
import { usePlanStore } from '@/stores/plan'

const plan = usePlanStore()
</script>

<template>
  <div
    class="flex items-center justify-between gap-4 px-4 py-3 border text-sm"
    style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface); font-family: var(--font-ui)"
  >
    <div>
      <p class="text-xs font-medium tracking-wider uppercase mb-1" style="color: var(--color-ink-muted)">
        Destaques do ciclo
      </p>
      <p style="color: var(--color-ink)">
        <span class="font-display text-2xl" style="color: var(--color-accent)">{{ plan.boostCreditsLeft }}</span>
        restantes
      </p>
    </div>
    <RouterLink
      :to="{ name: 'seller-plan' }"
      class="text-xs font-medium px-3 py-1.5 hover:shadow-offset transition-colors"
      style="border: 1px solid var(--color-hairline); border-radius: var(--radius); color: var(--color-ink-muted)"
    >
      Comprar mais
    </RouterLink>
  </div>
</template>
