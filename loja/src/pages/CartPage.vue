<script setup>
import { ref, onMounted, computed } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { formatCurrency } from '@/lib/formatters'
import api from '@/lib/api'

const appName = import.meta.env.VITE_APP_NAME ?? 'Marketplace'

const cart = useCartStore()
const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const loading = ref(true)
const removingId = ref(null)
const couponCode = ref('')
const applyingCoupon = ref(false)
const couponError = ref('')

onMounted(async () => {
  try {
    await cart.fetchCart()
  } finally {
    loading.value = false
  }
})

async function remove(itemId) {
  removingId.value = itemId
  try {
    await cart.removeItem(itemId)
  } catch {
    ui.toastError('Não foi possível remover o item.')
  } finally {
    removingId.value = null
  }
}

async function applyCoupon() {
  if (!couponCode.value.trim()) return
  couponError.value = ''
  applyingCoupon.value = true
  try {
    await cart.applyCoupon(couponCode.value.trim())
    ui.toastSuccess('Cupom aplicado!')
  } catch (err) {
    couponError.value = err.response?.data?.message ?? 'Cupom inválido ou expirado.'
  } finally {
    applyingCoupon.value = false
  }
}

function goToCheckout() {
  if (!auth.isAuthenticated) {
    router.push({ name: 'login', query: { redirect: '/checkout' } })
    return
  }
  router.push({ name: 'checkout' })
}

// Frete estimado por grupo (cotação rápida sem endereço definido)
const shippingEstimates = ref({})
async function estimateShipping() {
  try {
    const res = await api.post('/checkout/shipping-quote', {
      items: cart.items.map((i) => i.id),
    })
    shippingEstimates.value = res.data.data ?? {}
  } catch { /* silencioso */ }
}

const totalShipping = computed(() =>
  Object.values(shippingEstimates.value).reduce((s, v) => s + (v?.min ?? 0), 0),
)

const discount = computed(() => cart.coupon?.discount ?? 0)

const subtotal = computed(() =>
  cart.items.reduce((s, i) => s + (i.price_cents ?? 0), 0),
)

const total = computed(() => subtotal.value + totalShipping.value - discount.value)
</script>

<template>
  <div class="min-h-screen flex flex-col" style="background-color: var(--color-paper)">
    <!-- Header minimalista — igual ao checkout -->
    <header class="hairline-b px-6 py-4 flex items-center justify-between" style="background-color: var(--color-surface)">
      <RouterLink to="/" class="font-display text-xl" style="color: var(--color-ink)">
        {{ appName }}
      </RouterLink>
      <span class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Sacola</span>
    </header>

    <div class="flex-1 max-w-[1440px] mx-auto w-full px-4 md:px-8 py-8">
    <h1 class="font-display text-3xl mb-8" style="color: var(--color-ink)">Sacola</h1>

    <!-- Carregando -->
    <div v-if="loading" class="flex flex-col gap-4">
      <AppSkeleton v-for="i in 3" :key="i" height="96px" />
    </div>

    <!-- Vazia -->
    <div v-else-if="!cart.items.length" class="py-20 text-center">
      <p class="font-mono text-xs tracking-widest uppercase mb-4" style="color: var(--color-ink-muted)">SACOLA VAZIA</p>
      <p class="font-display text-4xl mb-6" style="color: var(--color-ink)">Nenhuma peça por aqui</p>
      <RouterLink
        to="/buscar"
        class="inline-flex items-center px-5 py-3 text-sm font-medium hover:shadow-offset transition-all"
        style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
      >
        Explorar o arquivo →
      </RouterLink>
    </div>

    <!-- Com itens -->
    <div v-else class="flex flex-col md:flex-row gap-8 items-start">

      <!-- Lista de itens agrupada por vendedor -->
      <div class="flex-1 min-w-0 flex flex-col gap-8">
        <div
          v-for="group in cart.groupedBySeller"
          :key="group.seller.id"
          class="border"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <!-- Header do grupo / vendedor -->
          <div
            class="px-4 py-3 hairline-b flex items-center gap-2"
            style="background-color: var(--color-surface)"
          >
            <RouterLink
              :to="{ name: 'store', params: { slug: group.seller.slug } }"
              class="text-sm font-semibold hover:underline"
              style="color: var(--color-ink); font-family: var(--font-ui)"
            >
              {{ group.seller.store_name }}
            </RouterLink>
            <span v-if="group.seller.is_verified" class="text-xs" style="color: var(--color-verified); font-family: var(--font-ui)">✓ verificado</span>
          </div>

          <!-- Itens do grupo -->
          <div class="divide-y" style="--tw-divide-color: var(--color-hairline)">
            <div
              v-for="item in group.items"
              :key="item.id"
              class="px-4 py-4 flex gap-4 items-center"
            >
              <!-- Imagem -->
              <RouterLink
                :to="{ name: 'product', params: { slug: item.slug } }"
                class="shrink-0"
              >
                <div
                  class="w-20 h-24 overflow-hidden"
                  style="background-color: var(--color-hairline); border-radius: var(--radius)"
                >
                  <img
                    v-if="item.cover_image"
                    :src="item.cover_image"
                    :alt="item.title"
                    class="w-full h-full object-cover"
                  />
                </div>
              </RouterLink>

              <!-- Info -->
              <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                  {{ item.brand?.name }}
                </p>
                <RouterLink
                  :to="{ name: 'product', params: { slug: item.slug } }"
                  class="text-sm font-medium hover:underline mt-0.5 block"
                  style="color: var(--color-ink); font-family: var(--font-ui)"
                >
                  {{ item.title }}
                </RouterLink>
                <p v-if="item.condition_label" class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
                  {{ item.condition_label }}
                  <template v-if="item.size"> · {{ item.size }}</template>
                </p>
              </div>

              <!-- Preço + remover -->
              <div class="flex flex-col items-end gap-2 shrink-0">
                <p class="font-display text-xl" style="color: var(--color-accent)">
                  {{ formatCurrency(item.price_cents) }}
                </p>
                <button
                  class="text-xs hover:underline transition-opacity"
                  style="color: var(--color-ink-muted); font-family: var(--font-ui)"
                  :disabled="removingId === item.id"
                  @click="remove(item.id)"
                >
                  {{ removingId === item.id ? 'Removendo...' : 'Remover' }}
                </button>
              </div>
            </div>
          </div>

          <!-- Frete estimado do grupo -->
          <div
            v-if="shippingEstimates[group.seller.id]"
            class="px-4 py-3 hairline-t text-xs"
            style="color: var(--color-ink-muted); font-family: var(--font-ui)"
          >
            Frete a partir de {{ formatCurrency(shippingEstimates[group.seller.id].min) }}
          </div>
        </div>
      </div>

      <!-- Resumo lateral -->
      <aside class="md:w-80 w-full shrink-0">
        <div
          class="border p-5 flex flex-col gap-4 sticky top-24"
          style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
        >
          <!-- Cupom -->
          <div>
            <p class="text-xs font-semibold tracking-wider uppercase mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
              Cupom de desconto
            </p>
            <div v-if="cart.coupon" class="flex items-center gap-2">
              <span
                class="flex-1 text-sm px-3 py-2 border"
                style="border-color: var(--color-verified); color: var(--color-verified); border-radius: var(--radius); font-family: var(--font-mono)"
              >
                ✓ {{ cart.coupon.code }} −{{ formatCurrency(discount) }}
              </span>
              <button class="text-xs hover:underline" style="color: var(--color-ink-muted)" @click="cart.removeCoupon()">✕</button>
            </div>
            <div v-else class="flex gap-2">
              <input
                v-model="couponCode"
                type="text"
                placeholder="Código do cupom"
                class="flex-1 min-w-0 pl-2 pr-2 py-2 text-sm border outline-none uppercase"
                style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-mono); color: var(--color-ink)"
                @keyup.enter="applyCoupon"
              />
              <AppButton variant="secondary" size="sm" class="shrink-0" :loading="applyingCoupon" @click="applyCoupon">
                Aplicar
              </AppButton>
            </div>
            <p v-if="couponError" class="text-xs mt-1" style="color: var(--color-accent); font-family: var(--font-ui)">
              {{ couponError }}
            </p>
          </div>

          <div class="hairline-t pt-3 flex flex-col gap-2">
            <div class="flex justify-between text-sm" style="font-family: var(--font-ui)">
              <span style="color: var(--color-ink-muted)">Subtotal ({{ cart.totalItems }} peça{{ cart.totalItems !== 1 ? 's' : '' }})</span>
              <span style="color: var(--color-ink)">{{ formatCurrency(subtotal) }}</span>
            </div>
            <div class="flex justify-between text-sm" style="font-family: var(--font-ui)">
              <span style="color: var(--color-ink-muted)">Frete estimado</span>
              <span style="color: var(--color-ink-muted)">calculado no checkout</span>
            </div>
            <div v-if="discount > 0" class="flex justify-between text-sm" style="font-family: var(--font-ui)">
              <span style="color: var(--color-verified)">Desconto cupom</span>
              <span style="color: var(--color-verified)">−{{ formatCurrency(discount) }}</span>
            </div>
          </div>

          <div class="hairline-t pt-3 flex justify-between items-baseline">
            <span class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Total (sem frete)</span>
            <span class="font-display text-2xl" style="color: var(--color-ink)">{{ formatCurrency(subtotal - discount) }}</span>
          </div>

          <!-- CTA -->
          <AppButton variant="primary" size="lg" class="w-full" @click="goToCheckout">
            Finalizar compra →
          </AppButton>

          <AppButton variant="secondary" size="lg" class="w-full" @click="router.push('/buscar')">
            Continuar comprando
          </AppButton>

          <p class="text-xs text-center" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            🔒 Pagamento protegido por escrow
          </p>
        </div>
      </aside>
    </div>

    <div class="h-16 md:h-0" />
    </div><!-- /flex-1 inner -->
  </div><!-- /min-h-screen -->
</template>
