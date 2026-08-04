import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/lib/api'

export const useCartStore = defineStore('cart', () => {
  const items = ref([])
  const coupon = ref(null)
  const loading = ref(false)

  const groupedBySeller = computed(() => {
    const groups = {}
    for (const item of items.value) {
      const sellerId = item.seller?.id ?? item.seller_id
      if (!groups[sellerId]) {
        groups[sellerId] = { seller: item.seller, items: [] }
      }
      groups[sellerId].items.push(item)
    }
    return Object.values(groups)
  })

  const totalItems = computed(() => items.value.length)

  const subtotal = computed(() =>
    items.value.reduce((sum, i) => sum + (i.price_cents ?? 0), 0),
  )

  async function fetchCart() {
    loading.value = true
    try {
      const { data } = await api.get('/cart')
      // API returns { grouped_by_seller, subtotal_cents, item_count }
      // Flatten grouped items into a single list for local state
      const groups = data.grouped_by_seller ?? []
      items.value = groups.flatMap(g =>
        (g.items ?? []).map(p => ({ ...p, seller: g.seller }))
      )
      coupon.value = data.coupon ?? null
    } catch { /* ignore network errors — keep stale state */ }
    finally { loading.value = false }
  }

  async function addItem(productId) {
    await api.post('/cart/items', { product_id: productId })
    await fetchCart()
  }

  async function removeItem(productId) {
    await api.delete(`/cart/items/${productId}`)
    items.value = items.value.filter((i) => i.id !== productId)
  }

  async function applyCoupon(code) {
    const { data } = await api.post('/cart/coupon', { code })
    coupon.value = data.data ?? data
  }

  function removeCoupon() {
    coupon.value = null
  }

  return { items, coupon, loading, groupedBySeller, totalItems, subtotal, fetchCart, addItem, removeItem, applyCoupon, removeCoupon }
})
