<script setup>
import { computed } from 'vue'
import { useSearchStore } from '@/stores/search'
import AppChip from '@/components/ui/AppChip.vue'

const search = useSearchStore()

const FILTER_LABELS = {
  brand: 'Marca', category: 'Categoria', condition: 'Condição',
  size: 'Tamanho', color: 'Cor', authenticated: 'Autenticado',
  verified_seller: 'Vendedor verificado', free_shipping: 'Frete grátis',
}

const queryLabel = computed(() => `"${search.query}"`)

const chips = computed(() => {
  const result = []
  for (const [key, value] of Object.entries(search.filters)) {
    if (!value || (Array.isArray(value) && value.length === 0)) continue
    const values = Array.isArray(value) ? value : [value]
    for (const v of values) {
      const label = FILTER_LABELS[key] ? `${FILTER_LABELS[key]}: ${v}` : v
      result.push({ key, value: v, label })
    }
  }
  return result
})
</script>

<template>
  <div v-if="chips.length || search.query" class="flex flex-wrap items-center gap-2">
    <!-- Chip da busca textual -->
    <AppChip
      v-if="search.query"
      :label="queryLabel"
      removable
      @remove="search.setQuery('')"
    />

    <!-- Chips dos filtros aplicados -->
    <AppChip
      v-for="chip in chips"
      :key="`${chip.key}-${chip.value}`"
      :label="chip.label"
      removable
      @remove="search.removeFilter(chip.key, chip.value)"
    />

    <!-- Limpar tudo -->
    <button
      v-if="chips.length > 1 || (chips.length && search.query)"
      class="text-xs underline underline-offset-2 transition-opacity hover:opacity-70"
      style="color: var(--color-ink-muted); font-family: var(--font-ui)"
      @click="search.clearFilters(); search.setQuery('')"
    >
      Limpar tudo
    </button>
  </div>
</template>
