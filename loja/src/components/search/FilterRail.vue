<script setup>
import { ref, computed } from 'vue'
import { useSearchStore } from '@/stores/search'

const props = defineProps({
  facets: { type: Object, default: () => ({}) },
})

const search = useSearchStore()
const openGroups = ref(new Set(['brand', 'category', 'condition', 'size']))

function toggle(group) {
  if (openGroups.value.has(group)) openGroups.value.delete(group)
  else openGroups.value.add(group)
}

function isActive(key, value) {
  const current = search.filters[key]
  if (!current) return false
  return Array.isArray(current) ? current.includes(value) : current === value
}

function toggleFilter(key, value) {
  const current = search.filters[key]
  if (Array.isArray(current)) {
    if (current.includes(value)) {
      search.removeFilter(key, value)
    } else {
      search.setFilter(key, [...current, value])
    }
  } else if (current === value) {
    search.removeFilter(key, value)
  } else {
    search.setFilter(key, value)
  }
}

// Faixa de preço
const minPrice = ref(search.filters.min_price ?? '')
const maxPrice = ref(search.filters.max_price ?? '')

function applyPriceRange() {
  if (minPrice.value) search.setFilter('min_price', minPrice.value)
  else search.removeFilter('min_price', search.filters.min_price)
  if (maxPrice.value) search.setFilter('max_price', maxPrice.value)
  else search.removeFilter('max_price', search.filters.max_price)
}

const CONDITIONS = [
  { value: 'new_tag', label: 'Novo c/ etiqueta' },
  { value: 'like_new', label: 'Como novo (Cond. A)' },
  { value: 'very_good', label: 'Muito bom (Cond. B)' },
  { value: 'good', label: 'Bom (Cond. C)' },
]
</script>

<template>
  <aside class="w-52 shrink-0 flex flex-col gap-0">

    <!-- Autenticado / Verificado (toggles rápidos) -->
    <div class="pb-4 mb-4 hairline-b">
      <label class="flex items-center gap-2 cursor-pointer text-sm py-1" style="font-family: var(--font-ui); color: var(--color-ink)">
        <input
          type="checkbox"
          :checked="search.filters.authenticated === 'true'"
          class="accent-verified"
          @change="toggleFilter('authenticated', 'true')"
        />
        <span style="color: var(--color-verified)">✓</span> Autenticados
      </label>
      <label class="flex items-center gap-2 cursor-pointer text-sm py-1" style="font-family: var(--font-ui); color: var(--color-ink)">
        <input
          type="checkbox"
          :checked="search.filters.verified_seller === 'true'"
          class="accent-verified"
          @change="toggleFilter('verified_seller', 'true')"
        />
        Vendedor verificado
      </label>
      <label class="flex items-center gap-2 cursor-pointer text-sm py-1" style="font-family: var(--font-ui); color: var(--color-ink)">
        <input
          type="checkbox"
          :checked="search.filters.free_shipping === 'true'"
          @change="toggleFilter('free_shipping', 'true')"
        />
        Frete grátis
      </label>
    </div>

    <!-- Faixa de preço -->
    <div class="pb-4 mb-4 hairline-b">
      <button
        class="w-full flex items-center justify-between text-xs font-semibold tracking-wider uppercase mb-3"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="toggle('price')"
      >
        Preço <span>{{ openGroups.has('price') ? '−' : '+' }}</span>
      </button>
      <div v-if="openGroups.has('price')" class="flex gap-2 items-center">
        <input
          v-model="minPrice"
          type="number"
          placeholder="Mín"
          class="w-full px-2 py-1.5 text-xs border outline-none"
          style="border-color: var(--color-hairline); border-radius: var(--radius); background: var(--color-surface); font-family: var(--font-ui); color: var(--color-ink)"
        />
        <span class="text-xs" style="color: var(--color-ink-muted)">–</span>
        <input
          v-model="maxPrice"
          type="number"
          placeholder="Máx"
          class="w-full px-2 py-1.5 text-xs border outline-none"
          style="border-color: var(--color-hairline); border-radius: var(--radius); background: var(--color-surface); font-family: var(--font-ui); color: var(--color-ink)"
        />
        <button
          class="text-xs px-2 py-1.5 border transition-colors hover:bg-ink hover:text-paper"
          style="border-color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
          @click="applyPriceRange"
        >
          OK
        </button>
      </div>
    </div>

    <!-- Condição -->
    <div class="pb-4 mb-4 hairline-b">
      <button
        class="w-full flex items-center justify-between text-xs font-semibold tracking-wider uppercase mb-3"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="toggle('condition')"
      >
        Condição <span>{{ openGroups.has('condition') ? '−' : '+' }}</span>
      </button>
      <div v-if="openGroups.has('condition')" class="flex flex-col gap-1">
        <label
          v-for="c in CONDITIONS"
          :key="c.value"
          class="flex items-center gap-2 cursor-pointer text-xs py-0.5"
          style="font-family: var(--font-mono); color: var(--color-ink)"
        >
          <input
            type="checkbox"
            :checked="isActive('condition', c.value)"
            @change="toggleFilter('condition', c.value)"
          />
          {{ c.label }}
        </label>
      </div>
    </div>

    <!-- Marcas (da API via facetas) -->
    <div v-if="facets.brands?.length" class="pb-4 mb-4 hairline-b">
      <button
        class="w-full flex items-center justify-between text-xs font-semibold tracking-wider uppercase mb-3"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="toggle('brand')"
      >
        Marca <span>{{ openGroups.has('brand') ? '−' : '+' }}</span>
      </button>
      <div v-if="openGroups.has('brand')" class="flex flex-col gap-1 max-h-48 overflow-y-auto">
        <label
          v-for="b in facets.brands"
          :key="b.value"
          class="flex items-center justify-between cursor-pointer text-xs py-0.5"
          style="font-family: var(--font-ui); color: var(--color-ink)"
        >
          <span class="flex items-center gap-2">
            <input
              type="checkbox"
              :checked="isActive('brand', b.value)"
              @change="toggleFilter('brand', b.value)"
            />
            {{ b.label }}
          </span>
          <span class="text-xs" style="color: var(--color-ink-muted)">{{ b.count }}</span>
        </label>
      </div>
    </div>

    <!-- Categorias -->
    <div v-if="facets.categories?.length" class="pb-4 mb-4 hairline-b">
      <button
        class="w-full flex items-center justify-between text-xs font-semibold tracking-wider uppercase mb-3"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="toggle('category')"
      >
        Categoria <span>{{ openGroups.has('category') ? '−' : '+' }}</span>
      </button>
      <div v-if="openGroups.has('category')" class="flex flex-col gap-1">
        <label
          v-for="c in facets.categories"
          :key="c.value"
          class="flex items-center justify-between cursor-pointer text-xs py-0.5"
          style="font-family: var(--font-ui); color: var(--color-ink)"
        >
          <span class="flex items-center gap-2">
            <input
              type="checkbox"
              :checked="isActive('category', c.value)"
              @change="toggleFilter('category', c.value)"
            />
            {{ c.label }}
          </span>
          <span class="text-xs" style="color: var(--color-ink-muted)">{{ c.count }}</span>
        </label>
      </div>
    </div>

    <!-- Tamanhos -->
    <div v-if="facets.sizes?.length" class="pb-4">
      <button
        class="w-full flex items-center justify-between text-xs font-semibold tracking-wider uppercase mb-3"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="toggle('size')"
      >
        Tamanho <span>{{ openGroups.has('size') ? '−' : '+' }}</span>
      </button>
      <div v-if="openGroups.has('size')" class="flex flex-wrap gap-1.5">
        <button
          v-for="s in facets.sizes"
          :key="s.value"
          class="px-2 py-1 text-xs border transition-all"
          :style="isActive('size', s.value)
            ? 'background-color: var(--color-ink); color: var(--color-paper); border-color: var(--color-ink); border-radius: var(--radius)'
            : 'background: transparent; color: var(--color-ink); border-color: var(--color-hairline); border-radius: var(--radius)'"
          style="font-family: var(--font-mono)"
          @click="toggleFilter('size', s.value)"
        >
          {{ s.label }}
        </button>
      </div>
    </div>
  </aside>
</template>
