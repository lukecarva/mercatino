import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/lib/api'

export const usePlanStore = defineStore('plan', () => {
  const subscription = ref(null)
  const plan = ref(null)
  const boostCreditsLeft = ref(0)
  const listingsUsed = ref(0)

  const currentPlanSlug = computed(() => plan.value?.slug ?? 'vitrine')
  const commissionRate = computed(() => plan.value?.commission_rate ?? 0.18)
  const maxActiveListings = computed(() => plan.value?.max_active_listings ?? 10)
  const isUnlimitedListings = computed(() => plan.value?.max_active_listings === null)

  const listingsLimit = computed(() => isUnlimitedListings.value ? Infinity : maxActiveListings.value)
  const listingsAtLimit = computed(() => !isUnlimitedListings.value && listingsUsed.value >= listingsLimit.value)

  // Verifica se um feature está habilitado no plano atual
  function can(feature) {
    if (!plan.value?.features) return false
    return !!plan.value.features[feature]
  }

  async function fetchSubscription() {
    try {
      const { data } = await api.get('/seller/subscription')
      subscription.value = data.data.subscription
      plan.value = data.data.plan
      boostCreditsLeft.value = data.data.boost_credits_left ?? 0
      listingsUsed.value = data.data.listings_used ?? 0
    } catch {
      // Fallback de demo apenas em dev (import() eliminado do bundle de produção).
      // Em produção, estado fica nulo e os computeds caem nos defaults (vitrine).
      if (import.meta.env.DEV) {
        const { MOCK_PLANS, MOCK_SELLER_SUBSCRIPTION } = await import('@/lib/mocks')
        const mockSub = MOCK_SELLER_SUBSCRIPTION
        plan.value = MOCK_PLANS.find(p => p.slug === mockSub.plan_slug) ?? MOCK_PLANS[1]
        subscription.value = mockSub
        boostCreditsLeft.value = mockSub.boosts_limit - mockSub.boosts_used
        listingsUsed.value = mockSub.listings_used
      }
    }
  }

  function reset() {
    subscription.value = null
    plan.value = null
    boostCreditsLeft.value = 0
    listingsUsed.value = 0
  }

  return {
    subscription, plan, boostCreditsLeft, listingsUsed,
    currentPlanSlug, commissionRate, maxActiveListings, isUnlimitedListings,
    listingsLimit, listingsAtLimit,
    can, fetchSubscription, reset,
  }
})
