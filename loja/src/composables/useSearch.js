import { watch, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useSearchStore } from '@/stores/search'

/**
 * Sincroniza o store de busca com a querystring da URL.
 * Chamado uma vez por página de busca/categoria/marca.
 */
export function useSearch() {
  const route = useRoute()
  const router = useRouter()
  const store = useSearchStore()

  // Lê a URL e hidrata o store na montagem
  function hydrateFromRoute() {
    const q = route.query
    store.query = q.q ?? ''
    store.sort = q.sort ?? 'relevance'
    store.page = Number(q.page) || 1

    const knownFilters = ['brand', 'category', 'condition', 'size', 'color',
      'min_price', 'max_price', 'authenticated', 'verified_seller', 'free_shipping']
    const filters = {}
    for (const key of knownFilters) {
      if (q[key]) {
        // Valores separados por vírgula viram array
        filters[key] = q[key].includes(',') ? q[key].split(',') : q[key]
      }
    }
    store.filters = filters
  }

  // Atualiza a URL sempre que o store mudar (sem empurrar nova entrada no histórico)
  watch(
    () => store.toQueryParams(),
    (params) => {
      router.replace({ query: params })
    },
    { deep: true },
  )

  hydrateFromRoute()

  const queryParams = computed(() => store.toQueryParams())

  return { store, queryParams }
}
