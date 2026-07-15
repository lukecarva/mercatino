import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useSearchStore = defineStore('search', () => {
  const query = ref('')
  const filters = ref({})
  const sort = ref('relevance')
  const page = ref(1)

  const hasActiveFilters = computed(() =>
    Object.keys(filters.value).some((k) => {
      const v = filters.value[k]
      return v !== null && v !== undefined && v !== '' && !(Array.isArray(v) && v.length === 0)
    }),
  )

  const activeFilterChips = computed(() => {
    const chips = []
    for (const [key, value] of Object.entries(filters.value)) {
      if (!value || (Array.isArray(value) && value.length === 0)) continue
      const values = Array.isArray(value) ? value : [value]
      for (const v of values) {
        chips.push({ key, value: v, label: `${key}: ${v}` })
      }
    }
    return chips
  })

  function setQuery(q) {
    query.value = q
    page.value = 1
  }

  function setFilter(key, value) {
    filters.value = { ...filters.value, [key]: value }
    page.value = 1
  }

  function removeFilter(key, value) {
    const current = filters.value[key]
    if (Array.isArray(current)) {
      filters.value = { ...filters.value, [key]: current.filter((v) => v !== value) }
    } else {
      const { [key]: _, ...rest } = filters.value
      filters.value = rest
    }
    page.value = 1
  }

  function clearFilters() {
    filters.value = {}
    page.value = 1
  }

  function setSort(value) {
    sort.value = value
    page.value = 1
  }

  function setPage(n) {
    page.value = n
  }

  function toQueryParams() {
    const params = {}
    if (query.value) params.q = query.value
    if (sort.value !== 'relevance') params.sort = sort.value
    if (page.value > 1) params.page = page.value
    for (const [key, value] of Object.entries(filters.value)) {
      if (value && !(Array.isArray(value) && value.length === 0)) {
        params[key] = Array.isArray(value) ? value.join(',') : value
      }
    }
    return params
  }

  return {
    query, filters, sort, page,
    hasActiveFilters, activeFilterChips,
    setQuery, setFilter, removeFilter, clearFilters, setSort, setPage, toQueryParams,
  }
})
