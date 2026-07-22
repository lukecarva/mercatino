<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, RouterLink } from 'vue-router'
import ProductCard from '@/components/product/ProductCard.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import SortMenu from '@/components/search/SortMenu.vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { useFavoriteIds } from '@/composables/useFavoriteIds'
import api from '@/lib/api'

const route = useRoute()
const auth = useAuthStore()
const ui = useUiStore()
const { favoriteIds } = useFavoriteIds()

const slug = computed(() => route.params.slug)

const store = ref(null)
const products = ref([])
const reviews = ref([])
const isLoading = ref(true)
const isError = ref(false)

async function fetchStore(newSlug) {
  isLoading.value = true
  isError.value = false
  store.value = null
  products.value = []
  reviews.value = []
  try {
    const [storeRes, prodsRes, revRes] = await Promise.all([
      api.get(`/stores/${newSlug}`),
      api.get(`/stores/${newSlug}/products`),
      api.get(`/stores/${newSlug}/reviews`).catch(() => ({ data: { data: [] } })),
    ])
    store.value = storeRes.data.data ?? storeRes.data
    products.value = prodsRes.data.data ?? prodsRes.data ?? []
    reviews.value = revRes.data.data ?? revRes.data ?? []
  } catch {
    isError.value = true
  } finally {
    isLoading.value = false
  }
}

watch(slug, fetchStore, { immediate: true })

const following = ref(false)
async function toggleFollow() {
  if (!auth.isAuthenticated) {
    ui.toastError('Faça login para seguir a loja.')
    return
  }
  try {
    if (following.value) {
      await api.delete(`/sellers/${slug.value}/follow`)
    } else {
      await api.post(`/sellers/${slug.value}/follow`)
    }
    following.value = !following.value
    ui.toastSuccess(following.value ? 'Loja seguida!' : 'Deixou de seguir.')
  } catch {
    ui.toastError('Não foi possível seguir a loja.')
  }
}

function openStoreChat() {
  if (!store.value) return
  ui.openChat({
    withUser: {
      id:   store.value.user_id,
      name: store.value.store_name,
      slug: store.value.slug,
    },
    messages: [],
  })
}
</script>

<template>
  <!-- Loading -->
  <div v-if="isLoading" class="max-w-[1440px] mx-auto px-4 md:px-8">
    <AppSkeleton height="200px" class="mb-6" />
    <AppSkeleton height="28px" width="30%" class="mb-2" />
    <AppSkeleton height="14px" width="50%" class="mb-8" />
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
      <div v-for="i in 8" :key="i" class="flex flex-col gap-2">
        <AppSkeleton height="240px" />
        <AppSkeleton height="12px" width="60%" />
        <AppSkeleton height="16px" width="40%" />
      </div>
    </div>
  </div>

  <!-- Erro -->
  <div v-else-if="isError" class="max-w-[1440px] mx-auto px-4 md:px-8 py-20 text-center">
    <p class="font-display text-4xl mb-4" style="color: var(--color-ink)">Loja não encontrada</p>
    <RouterLink to="/buscar" class="text-sm underline" style="color: var(--color-accent)">Ver todas as peças</RouterLink>
  </div>

  <div v-else-if="store">
    <!-- Banner + header da loja -->
    <div
      class="relative h-40 md:h-56"
      style="background-color: var(--color-hairline)"
    >
      <img
        v-if="store.banner"
        :src="store.banner"
        :alt="store.store_name"
        class="w-full h-full object-cover"
      />
      <div
        class="absolute inset-0"
        style="background: linear-gradient(to top, rgba(22,19,15,0.4) 0%, transparent 60%)"
      />
    </div>

    <div class="max-w-[1440px] mx-auto px-4 md:px-8 mt-8">
      <!-- Info da loja -->
      <div class="relative z-10 mb-6 md:mb-8">

        <!-- Avatar -->
        <div
          class="w-20 h-20 border-4 flex items-center justify-center text-2xl font-bold shrink-0 -mt-10 mb-3"
          style="border-color: var(--color-surface); background-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-display)"
        >
          {{ store.store_name?.[0] ?? '?' }}
        </div>

        <!-- Nome + stats + ações -->
        <div class="flex items-start justify-between gap-4">
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h1 class="font-display text-2xl md:text-3xl" style="color: var(--color-ink)">
                {{ store.store_name }}
              </h1>
              <span v-if="store.is_verified" class="text-xs px-2 py-0.5 shrink-0" style="background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)">
                ✓ VERIFICADO
              </span>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1.5 text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              <span v-if="store.rating_avg">★ {{ Number(store.rating_avg).toFixed(1) }}</span>
              <span v-if="store.sales_count">{{ store.sales_count }} vendas</span>
              <span v-if="store.city">{{ store.city }}<template v-if="store.state">, {{ store.state }}</template></span>
            </div>
          </div>

          <!-- Ações -->
          <div class="flex gap-2 shrink-0">
            <AppButton variant="secondary" disabled class="opacity-40 cursor-not-allowed" title="Em breve">
              + Seguir
            </AppButton>
            <button
              class="inline-flex items-center px-4 py-2.5 text-sm border transition-all hover:shadow-offset"
              style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
              @click="openStoreChat"
            >
              Mensagem
            </button>
          </div>
        </div>
      </div>

      <!-- Bio -->
      <p v-if="store.bio" class="text-sm mb-8 max-w-xl leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        {{ store.bio }}
      </p>

      <!-- Barra de controle: total + sort -->
      <div class="flex items-center justify-between mb-6 hairline-b pb-4">
        <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          {{ products.length }} peça{{ products.length !== 1 ? 's' : '' }} à venda
        </p>
        <SortMenu />
      </div>

      <!-- Grade de anúncios -->
      <div v-if="products.length" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <ProductCard
          v-for="product in products"
          :key="product.id"
          :product="product"
          :initial-favorited="favoriteIds.has(product.id)"
        />
      </div>

      <div v-else class="py-20 text-center">
        <p class="font-mono text-xs tracking-widest uppercase mb-3" style="color: var(--color-ink-muted)">
          NENHUMA PEÇA
        </p>
        <p class="font-display text-3xl" style="color: var(--color-ink)">
          Esta loja ainda não tem anúncios ativos
        </p>
      </div>

      <!-- Políticas da loja -->
      <div v-if="store.policies" class="mt-12 hairline-t pt-8">
        <h2 class="font-display text-xl mb-3" style="color: var(--color-ink)">Políticas da loja</h2>
        <p class="text-sm leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          {{ store.policies }}
        </p>
      </div>

      <!-- Avaliações -->
      <div class="mt-12 hairline-t pt-8">
        <div class="flex items-baseline justify-between mb-6">
          <h2 class="font-display text-2xl" style="color: var(--color-ink)">Avaliações</h2>
          <span class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
            <template v-if="store.rating_avg">★ {{ Number(store.rating_avg).toFixed(1) }} · </template>{{ reviews.length }} avaliações
          </span>
        </div>

        <div v-if="reviews.length" class="flex flex-col gap-4">
          <div
            v-for="review in reviews"
            :key="review.id"
            class="border p-5"
            style="border-color: var(--color-hairline); border-radius: var(--radius); background: var(--color-surface)"
          >
            <!-- Cabeçalho da avaliação -->
            <div class="flex items-start justify-between gap-4 mb-3">
              <div>
                <div class="flex items-center gap-1 mb-1">
                  <span
                    v-for="n in 5"
                    :key="n"
                    class="text-sm"
                    :style="n <= review.rating ? 'color: var(--color-verified-foil)' : 'color: var(--color-hairline)'"
                  >★</span>
                </div>
                <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
                  {{ review.buyer?.name ?? review.reviewer_name ?? 'Comprador' }}
                  <template v-if="review.product?.title"> · {{ review.product.title }}</template>
                </p>
              </div>
              <p class="text-xs shrink-0" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
                {{ new Date(review.created_at).toLocaleDateString('pt-BR') }}
              </p>
            </div>

            <!-- Comentário -->
            <p class="text-sm leading-relaxed" style="color: var(--color-ink); font-family: var(--font-ui)">
              {{ review.comment }}
            </p>

            <!-- Resposta do vendedor -->
            <div
              v-if="review.reply"
              class="mt-3 pt-3 pl-4"
              style="border-left: 2px solid var(--color-hairline)"
            >
              <p class="text-xs font-semibold mb-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                Resposta da loja
              </p>
              <p class="text-sm leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                {{ review.reply }}
              </p>
            </div>
          </div>
        </div>

        <div v-else class="py-10 text-center">
          <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Esta loja ainda não tem avaliações.
          </p>
        </div>
      </div>

      <div class="h-16 md:h-0" />
    </div>
  </div>
</template>
