<script setup>
import { formatCurrency } from '@/lib/formatters'

defineProps({
  available: { type: Number, default: 0 },
  pending:   { type: Number, default: 0 },
  loading:   Boolean,
})

defineEmits(['withdraw'])
</script>

<template>
  <div
    class="border p-5 flex flex-col gap-4"
    style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
  >
    <p class="text-xs font-semibold tracking-wider uppercase" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Saldo
    </p>

    <div class="flex gap-6">
      <div>
        <p class="text-xs mb-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Disponível</p>
        <p class="font-display text-3xl" style="color: var(--color-verified)">
          {{ loading ? '—' : formatCurrency(available) }}
        </p>
      </div>
      <div class="hairline-l pl-6">
        <p class="text-xs mb-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Em escrow</p>
        <p class="font-display text-xl" style="color: var(--color-ink-muted)">
          {{ loading ? '—' : formatCurrency(pending) }}
        </p>
      </div>
    </div>

    <button
      class="self-start text-sm px-4 py-2 border hover:shadow-offset transition-all disabled:opacity-40"
      style="border-color: var(--color-ink); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-ui)"
      :disabled="available <= 0 || loading"
      @click="$emit('withdraw')"
    >
      Solicitar saque
    </button>
  </div>
</template>
