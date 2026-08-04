import { computed } from 'vue'
import { useQuery } from '@tanstack/vue-query'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/api'

export function useFavoriteIds() {
  const auth = useAuthStore()

  const { data: favorites } = useQuery({
    queryKey: ['favorites'],
    queryFn: () => api.get('/favorites').then(r => r.data.data ?? []),
    enabled: computed(() => auth.isAuthenticated),
    staleTime: 1000 * 60 * 5,
  })

  const favoriteIds = computed(() => new Set((favorites.value ?? []).map(p => p.id)))

  return { favoriteIds }
}
