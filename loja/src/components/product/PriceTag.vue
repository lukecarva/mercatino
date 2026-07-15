<script setup>
import { computed } from 'vue'
import { formatCurrency } from '@/lib/formatters'

const props = defineProps({
  price: { type: Number, required: true },
  originalPrice: Number,
  pixDiscount: { type: Number, default: 0.05 },
  size: { type: String, default: 'md' },
})

const pixPrice = computed(() => Math.round(props.price * (1 - props.pixDiscount)))
const discountPercent = computed(() => {
  if (!props.originalPrice || props.originalPrice <= props.price) return null
  return Math.round((1 - props.price / props.originalPrice) * 100)
})
</script>

<template>
  <div class="flex flex-col gap-0.5">
    <!-- Preço atual em acento -->
    <p
      class="font-display leading-none"
      :class="size === 'lg' ? 'text-3xl' : size === 'sm' ? 'text-lg' : 'text-2xl'"
      style="color: var(--color-accent)"
    >
      {{ formatCurrency(price) }}
      <span v-if="discountPercent" class="ml-2 text-sm font-ui font-medium px-1.5 py-0.5" style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)">
        -{{ discountPercent }}%
      </span>
    </p>

    <!-- Preço original riscado -->
    <p v-if="originalPrice && originalPrice > price" class="text-xs line-through" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      {{ formatCurrency(originalPrice) }}
    </p>

    <!-- Desconto Pix -->
    <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
      PIX {{ formatCurrency(pixPrice) }}
      <span style="color: var(--color-verified)"> ({{ Math.round(pixDiscount * 100) }}% off)</span>
    </p>
  </div>
</template>
