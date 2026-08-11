<script setup>
import { formatCurrency } from '@/lib/formatters'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'

defineProps({
  groups: { type: Array, default: () => [] }, // [{ seller, options, selected }]
  loading: Boolean,
})

const emit = defineEmits(['select'])
</script>

<template>
  <div class="flex flex-col gap-6">
    <div v-if="loading" class="flex flex-col gap-4">
      <AppSkeleton v-for="i in 2" :key="i" height="80px" />
    </div>

    <div v-else v-for="group in groups" :key="group.seller.id" class="flex flex-col gap-2">
      <p class="text-xs font-semibold tracking-wider uppercase mb-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Vendedor: {{ group.seller.store_name }}
      </p>

      <label
        v-for="opt in group.options"
        :key="opt.id"
        class="flex items-center gap-3 p-3 border cursor-pointer transition-all"
        :style="group.selected === opt.id
          ? 'border-color: var(--color-ink); background-color: var(--color-surface); border-radius: var(--radius)'
          : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
        @click="$emit('select', { sellerId: group.seller.id, optionId: opt.id })"
      >
        <span
          class="w-4 h-4 border-2 rounded-full flex items-center justify-center shrink-0"
          :style="group.selected === opt.id
            ? 'border-color: var(--color-ink); background-color: var(--color-ink)'
            : 'border-color: var(--color-hairline)'"
        >
          <span v-if="group.selected === opt.id" class="w-1.5 h-1.5 rounded-full" style="background-color: var(--color-paper)" />
        </span>

        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium" style="color: var(--color-ink); font-family: var(--font-ui)">
            {{ opt.name }}
          </p>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
            {{ opt.delivery_days ? `${opt.delivery_days} dias úteis` : 'Prazo a confirmar' }}
          </p>
        </div>

        <p class="text-sm font-semibold shrink-0" :style="opt.price === 0 ? 'color: var(--color-verified)' : 'color: var(--color-ink)'" style="font-family: var(--font-ui)">
          {{ opt.price === 0 ? 'Grátis' : formatCurrency(opt.price) }}
        </p>
      </label>
    </div>
  </div>
</template>
