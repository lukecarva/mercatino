<script setup>
import { computed, watch, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useInfiniteQuery } from '@tanstack/vue-query'
import { useSeo } from '@/lib/seo'
import ProductCard from '@/components/product/ProductCard.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import FilterRail from '@/components/search/FilterRail.vue'
import FilterSheet from '@/components/search/FilterSheet.vue'
import AppliedChips from '@/components/search/AppliedChips.vue'
import SortMenu from '@/components/search/SortMenu.vue'
import { useSearch } from '@/composables/useSearch'
import { useInfiniteScroll } from '@/composables/useInfiniteScroll'
import { useFavoriteIds } from '@/composables/useFavoriteIds'
import api from '@/lib/api'
import { useUiStore } from '@/stores/ui'

const route = useRoute()
const ui = useUiStore()
const { store: search, queryParams } = useSearch()
const { favoriteIds } = useFavoriteIds()

// SEO dinâmico por rota
watch(
  () => [route.name, route.params.slug, search.query],
  () => {
    const slug = route.params.slug
    const q    = search.query
    if (route.name === 'brand' && slug) {
      useSeo({ title: `${slug} — Peças Originais`, description: `Encontre peças originais da marca ${slug} no Mercatino.` })
    } else if (route.name === 'category' && slug) {
      useSeo({ title: `${slug} — Brechó Premium`, description: `${slug} originais e autenticadas no Mercatino.` })
    } else {
      useSeo({ title: q ? `Busca: ${q}` : 'Buscar peças', description: 'Busque por marca, categoria, tamanho ou condição no Mercatino.' })
    }
  },
  { immediate: true },
)

// Pré-filtra por rota de marca/categoria
watch(
  () => route.name,
  () => {
    if (route.name === 'brand' && route.params.slug) {
      search.setFilter('brand', route.params.slug)
    } else if (route.name === 'category' && route.params.slug) {
      search.setFilter('category', route.params.slug)
    }
  },
  { immediate: true },
)

// Busca com paginação infinita
const {
  data,
  isLoading,
  isFetchingNextPage,
  hasNextPage,
  fetchNextPage,
  isError,
  refetch,
} = useInfiniteQuery({
  queryKey: computed(() => ['products', 'search', queryParams.value]),
  queryFn: ({ pageParam = 1 }) =>
    api.get('/products', { params: { ...queryParams.value, page: pageParam } })
      .then((r) => r.data),
  getNextPageParam: (last) =>
    last.meta?.current_page < last.meta?.last_page
      ? last.meta.current_page + 1
      : undefined,
  keepPreviousData: true,
})

// Todos os produtos achatados de todas as páginas
const allProducts = computed(() =>
  data.value?.pages.flatMap((p) => p.data ?? []) ?? [],
)

const totalResults = computed(() => data.value?.pages[0]?.meta?.total ?? 0)
const facets = computed(() => data.value?.pages[0]?.facets ?? {})

// Scroll infinito: carrega próxima página ao ver o sentinel
const { sentinel } = useInfiniteScroll(() => {
  if (hasNextPage.value && !isFetchingNextPage.value) fetchNextPage()
})

// Salvar busca
const savingSearch = ref(false)
async function saveSearch() {
  savingSearch.value = true
  try {
    await api.post('/saved-searches', { filters: queryParams.value })
    ui.toastSuccess('Busca salva! Você receberá alertas quando houver peças novas.')
  } catch {
    ui.toastError('Faça login para salvar buscas.')
  } finally {
    savingSearch.value = false
  }
}
</script>

<template>
  <div class="max-w-[1440px] mx-auto px-4 md:px-8 py-6">

    <!-- Chips de filtros aplicados -->
    <div class="mb-4">
      <AppliedChips />
    </div>

    <div class="flex gap-8">
      <!-- Filtros desktop (trilho fixo) -->
      <FilterRail class="hidden md:flex flex-col" :facets="facets" />

      <!-- Conteúdo principal -->
      <div class="flex-1 min-w-0">

        <!-- Barra de controle: resultados + sort -->
        <div class="flex items-center justify-between mb-5 gap-4">
          <div class="flex items-center gap-3">
            <!-- Filtrar (mobile) -->
            <FilterSheet class="md:hidden" :facets="facets" :total-results="totalResults" />

            <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              <span v-if="!isLoading">
                {{ totalResults.toLocaleString('pt-BR') }} peça{{ totalResults !== 1 ? 's' : '' }}
              </span>
              <AppSkeleton v-else width="80px" height="14px" class="inline-block" />
            </p>
          </div>

          <div class="flex items-center gap-3">
            <!-- Salvar busca -->
            <button
              class="hidden md:block text-xs hover:underline underline-offset-2"
              style="color: var(--color-ink-muted); font-family: var(--font-ui)"
              :disabled="savingSearch"
              @click="saveSearch"
            >
              ♡ Salvar busca / me avise
            </button>
            <SortMenu />
          </div>
        </div>

        <!-- Estado: erro -->
        <div v-if="isError" class="py-16 text-center">
          <p class="font-display text-2xl mb-4" style="color: var(--color-ink)">Ops, algo falhou</p>
          <p class="text-sm mb-6" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Não conseguimos carregar os resultados.
          </p>
          <button
            class="text-sm underline"
            style="color: var(--color-accent); font-family: var(--font-ui)"
            @click="refetch"
          >
            Tentar novamente
          </button>
        </div>

        <!-- Estado: carregando (skeletons) -->
        <div v-else-if="isLoading" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
          <div v-for="i in 12" :key="i" class="flex flex-col gap-2">
            <AppSkeleton height="280px" />
            <AppSkeleton height="12px" width="55%" />
            <AppSkeleton height="10px" width="75%" />
            <AppSkeleton height="14px" width="45%" />
          </div>
        </div>

        <!-- Estado: vazio -->
        <div v-else-if="!allProducts.length" class="py-20 text-center">
          <p class="font-mono text-xs tracking-widest uppercase mb-3" style="color: var(--color-ink-muted)">
            NENHUM RESULTADO
          </p>
          <p class="font-display text-3xl mb-4" style="color: var(--color-ink)">
            Nenhuma peça encontrada
          </p>
          <p class="text-sm mb-6 max-w-xs mx-auto" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Tente ajustar os filtros ou salve a busca para receber um alerta quando chegar algo novo.
          </p>
          <button
            class="text-sm px-4 py-2 border hover:shadow-offset transition-all"
            style="border-color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
            :disabled="savingSearch"
            @click="saveSearch"
          >
            ♡ Me avisar quando houver peças
          </button>
        </div>

        <!-- Grade de resultados -->
        <template v-else>
          <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            <ProductCard
              v-for="product in allProducts"
              :key="product.id"
              :product="product"
              :initial-favorited="favoriteIds.has(product.id)"
            />
          </div>

          <!-- Skeleton de próxima página -->
          <div v-if="isFetchingNextPage" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mt-6">
            <div v-for="i in 8" :key="i" class="flex flex-col gap-2">
              <AppSkeleton height="260px" />
              <AppSkeleton height="12px" width="55%" />
              <AppSkeleton height="14px" width="40%" />
            </div>
          </div>

          <!-- Sentinel de infinite scroll -->
          <div ref="sentinel" class="h-4 mt-4" aria-hidden="true" />

          <!-- Fim dos resultados -->
          <p
            v-if="!hasNextPage && allProducts.length"
            class="text-center text-xs mt-8"
            style="color: var(--color-ink-muted); font-family: var(--font-mono)"
          >
            — {{ totalResults.toLocaleString('pt-BR') }} peça{{ totalResults !== 1 ? 's' : '' }} no arquivo —
          </p>
        </template>
      </div>
    </div>

    <!-- Espaço para bottom nav mobile -->
    <div class="h-20 md:h-0" />
  </div>
</template>
