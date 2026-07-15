<script setup>
import { ref } from 'vue'
import { useSearchStore } from '@/stores/search'

const search = useSearchStore()
const open = ref(false)

const OPTIONS = [
  { value: 'relevance', label: 'Relevância' },
  { value: 'newest', label: 'Recém-chegados' },
  { value: 'price_asc', label: 'Menor preço' },
  { value: 'price_desc', label: 'Maior preço' },
  { value: 'favorites', label: 'Mais favoritados' },
]

const current = () => OPTIONS.find((o) => o.value === search.sort) ?? OPTIONS[0]

function select(value) {
  search.setSort(value)
  open.value = false
}
</script>

<template>
  <div class="relative">
    <button
      class="flex items-center gap-2 text-sm border px-3 py-2 hover:shadow-offset transition-all"
      style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
      @click="open = !open"
    >
      <span>{{ current().label }}</span>
      <span class="text-xs" style="color: var(--color-ink-muted)">▾</span>
    </button>

    <Transition name="dropdown">
      <div
        v-if="open"
        class="absolute right-0 top-full mt-1 z-30 min-w-[160px] py-1 border"
        style="background-color: var(--color-surface); border-color: var(--color-hairline); border-radius: var(--radius); box-shadow: 4px 4px 0 var(--color-ink)"
      >
        <button
          v-for="opt in OPTIONS"
          :key="opt.value"
          class="w-full text-left px-4 py-2 text-sm transition-colors"
          :style="search.sort === opt.value
            ? 'background-color: var(--color-hairline); color: var(--color-ink); font-family: var(--font-ui)'
            : 'color: var(--color-ink); font-family: var(--font-ui)'"
          :class="search.sort !== opt.value && 'hover:bg-paper'"
          @click="select(opt.value)"
        >
          {{ opt.label }}
        </button>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.dropdown-enter-active, .dropdown-leave-active { transition: all 150ms ease; }
.dropdown-enter-from, .dropdown-leave-to { opacity: 0; transform: translateY(-4px); }
</style>
