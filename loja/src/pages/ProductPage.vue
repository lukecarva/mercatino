<script setup>
import { ref, computed, watch } from 'vue'
import { useRoute, RouterLink, useRouter } from 'vue-router'
import { useSeo, injectProductSchema, injectBreadcrumbSchema } from '@/lib/seo'
import Gallery from '@/components/product/Gallery.vue'
import AuthenticitySeal from '@/components/product/AuthenticitySeal.vue'
import ConditionTag from '@/components/product/ConditionTag.vue'
import OfferBox from '@/components/product/OfferBox.vue'
import ProductCard from '@/components/product/ProductCard.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { formatLotCode } from '@/lib/formatters'
import api from '@/lib/api'

const route = useRoute()
const router = useRouter()
const cart = useCartStore()
const auth = useAuthStore()
const ui = useUiStore()

const slug = computed(() => route.params.slug)

const product = ref(null)
const related = ref([])
const isLoading = ref(true)
const isError = ref(false)

async function fetchProduct(newSlug) {
  isLoading.value = true
  isError.value = false
  product.value = null
  related.value = []
  try {
    const { data } = await api.get(`/products/${newSlug}`)
    product.value = data.data ?? data

    // Peças relacionadas: mesma categoria, excluindo a atual
    const catSlug = product.value?.category?.slug
    if (catSlug) {
      const rel = await api.get('/products', { params: { category: catSlug, per_page: 5 } })
      related.value = (rel.data.data ?? rel.data).filter(p => p.slug !== newSlug)
    }
  } catch {
    isError.value = true
  } finally {
    isLoading.value = false
  }
}

watch(slug, fetchProduct, { immediate: true })

watch(product, (p) => {
  if (!p) return
  useSeo({
    title:       `${p.brand?.name ? p.brand.name + ' — ' : ''}${p.title}`,
    description: p.description ?? `${p.title} autêntico. Condição: ${p.condition}.`,
    image:       p.cover_image ?? p.images?.[0]?.url,
    type:        'product',
  })
  injectProductSchema(p)
  injectBreadcrumbSchema([
    { label: 'Início', url: '/' },
    ...(p.category ? [{ label: p.category.name, url: `/categoria/${p.category.slug}` }] : []),
    { label: p.title },
  ])
})

const images = computed(() => {
  const p = product.value
  if (!p) return []
  if (p.images?.length) return p.images.map(img => ({ url: img.url ?? img, alt: p.title }))
  if (p.cover_image) return [{ url: p.cover_image, alt: p.title }]
  return []
})

const sizeSystem = ref('BR')
const SIZE_SYSTEMS = ['BR', 'EU', 'US']

const showOfferBox = ref(false)

const addingToCart = ref(false)
async function addToCart() {
  if (!auth.isAuthenticated) {
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }
  addingToCart.value = true
  try {
    await cart.addItem(product.value.id)
    ui.toastSuccess('Peça adicionada à sacola!')
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Não foi possível adicionar à sacola.')
  } finally {
    addingToCart.value = false
  }
}

const buyingNow = ref(false)
async function buyNow() {
  if (!auth.isAuthenticated) {
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }
  buyingNow.value = true
  try {
    await cart.addItem(product.value.id)
    router.push({ name: 'checkout' })
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Não foi possível iniciar a compra.')
    buyingNow.value = false
  }
}

const favoriting = ref(false)
const isFavorited = ref(false)
async function toggleFavorite() {
  if (!auth.isAuthenticated) {
    router.push({ name: 'login', query: { redirect: route.fullPath } })
    return
  }
  favoriting.value = true
  try {
    if (isFavorited.value) {
      await api.delete(`/favorites/${product.value.id}`)
    } else {
      await api.post(`/favorites/${product.value.id}`)
    }
    isFavorited.value = !isFavorited.value
    ui.toastSuccess(isFavorited.value ? 'Salvo nos favoritos' : 'Removido dos favoritos')
  } finally {
    favoriting.value = false
  }
}

async function share() {
  const url = location.href
  if (navigator.share) {
    try { await navigator.share({ title: product.value?.title, url }) } catch { /* cancelado */ }
  } else {
    try {
      await navigator.clipboard.writeText(url)
      ui.toastSuccess('Link copiado!')
    } catch {
      prompt('Copie o link:', url)
    }
  }
}

const showAuthModal = ref(false)

function openProductChat() {
  if (!product.value) return
  ui.openChat({
    withUser: {
      id:   product.value.seller?.user_id,
      name: product.value.seller?.store_name,
      slug: product.value.seller?.slug ?? null,
    },
    product: {
      id:          product.value.id,
      slug:        product.value.slug,
      title:       product.value.title,
      cover_image: product.value.cover_image ?? product.value.images?.[0]?.url,
    },
    messages: [],
  })
}

function formatPrice(cents) {
  return (cents / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2 })
}
</script>

<template>
  <!-- Loading -->
  <div v-if="isLoading" class="max-w-[1200px] mx-auto px-4 md:px-8 py-8">
    <div class="grid grid-cols-1 md:grid-cols-[1fr_340px] lg:grid-cols-[1fr_400px] gap-8">
      <AppSkeleton height="560px" />
      <div class="flex flex-col gap-4">
        <AppSkeleton height="12px" width="30%" />
        <AppSkeleton height="28px" width="85%" />
        <AppSkeleton height="12px" width="20%" />
        <AppSkeleton height="88px" />
        <AppSkeleton height="48px" />
        <AppSkeleton height="44px" />
      </div>
    </div>
  </div>

  <!-- Erro -->
  <div v-else-if="isError" class="max-w-[1200px] mx-auto px-4 md:px-8 py-20 text-center">
    <p class="font-mono text-xs tracking-widest uppercase mb-3" style="color: var(--color-ink-muted)">ERRO 404</p>
    <p class="font-display text-4xl mb-6" style="color: var(--color-ink)">Peça não encontrada</p>
    <RouterLink to="/buscar" class="text-sm underline" style="color: var(--color-accent)">Ver todas as peças</RouterLink>
  </div>

  <!-- Produto -->
  <div v-else-if="product" class="max-w-[1200px] mx-auto px-4 md:px-8 py-4 md:py-6">

    <!-- Breadcrumb -->
    <nav class="flex items-center gap-1.5 text-xs mb-5" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      <RouterLink to="/" class="hover:underline">Início</RouterLink>
      <span>/</span>
      <RouterLink
        v-if="product.category"
        :to="{ name: 'category', params: { slug: product.category.slug } }"
        class="hover:underline"
      >{{ product.category.name }}</RouterLink>
      <span v-if="product.category">/</span>
      <span class="truncate max-w-[240px]" style="color: var(--color-ink)">{{ product.title }}</span>
    </nav>

    <!-- Layout principal: galeria + painel -->
    <div class="grid grid-cols-1 md:grid-cols-[1fr_340px] lg:grid-cols-[1fr_400px] gap-6 lg:gap-10">

      <!-- ── Galeria ── -->
      <div>
        <Gallery :images="images" :title="product.title" />
      </div>

      <!-- ── Painel de informações ── -->
      <aside>
        <div class="flex flex-col gap-4 md:sticky md:top-20">

          <!-- 1. Marca + Título + Lote -->
          <div>
            <RouterLink
              v-if="product.brand"
              :to="{ name: 'brand', params: { slug: product.brand.slug } }"
              class="inline-block text-[11px] font-bold tracking-widest uppercase hover:underline"
              style="color: var(--color-ink-muted); font-family: var(--font-ui)"
            >{{ product.brand.name }}</RouterLink>
            <h1
              class="font-display leading-tight mt-0.5"
              style="color: var(--color-ink); font-size: clamp(1.25rem, 2vw, 1.75rem)"
            >{{ product.title }}</h1>
            <p class="text-[11px] mt-1" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ formatLotCode(product.id) }}
            </p>
          </div>

          <!-- 2. Card de preço -->
          <div
            class="p-4 border"
            style="background-color: var(--color-surface); border-color: var(--color-hairline); border-radius: var(--radius)"
          >
            <div v-if="product.original_price" class="flex items-center gap-2 mb-1.5">
              <span class="text-sm line-through" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                R$ {{ formatPrice(product.original_price) }}
              </span>
              <span
                class="text-xs font-bold px-1.5 py-0.5"
                style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
              >-{{ Math.round((1 - product.price / product.original_price) * 100) }}%</span>
            </div>
            <p class="font-display leading-none" style="color: var(--color-accent); font-size: clamp(1.75rem, 3vw, 2.25rem)">
              R$ {{ formatPrice(product.price) }}
            </p>
            <p class="text-xs mt-2" style="font-family: var(--font-ui); color: var(--color-ink-muted)">
              No PIX: <strong style="color: var(--color-ink)">R$ {{ formatPrice(product.price * 0.95) }}</strong>
              <span style="color: var(--color-verified)"> (5% off)</span>
            </p>
          </div>

          <!-- 3. Condição + Tamanho -->
          <div class="flex flex-wrap items-center gap-2">
            <ConditionTag v-if="product.condition" :condition="product.condition" />
            <div v-if="product.size" class="flex items-center gap-1.5">
              <button
                v-for="sys in SIZE_SYSTEMS"
                :key="sys"
                class="text-xs px-2 py-0.5 border transition-all"
                :style="sizeSystem === sys
                  ? 'background-color: var(--color-ink); color: var(--color-paper); border-color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-mono)'
                  : 'color: var(--color-ink-muted); border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-mono)'"
                @click="sizeSystem = sys"
              >{{ sys }}</button>
              <span class="text-sm font-semibold" style="font-family: var(--font-mono); color: var(--color-ink)">
                {{ product.size }}
              </span>
            </div>
          </div>

          <!-- 4. Autenticidade -->
          <div
            v-if="product.authenticity_status === 'verified'"
            class="flex items-center gap-3 p-3 border"
            style="border-color: var(--color-verified); border-radius: var(--radius); background-color: var(--color-surface)"
          >
            <AuthenticitySeal :tier="product.authenticity_tier ?? 'authenticated'" size="sm" />
            <div>
              <p class="text-xs font-semibold" style="color: var(--color-verified); font-family: var(--font-ui)">
                Autenticidade verificada
              </p>
              <button
                class="text-xs underline mt-0.5"
                style="color: var(--color-ink-muted); font-family: var(--font-ui)"
                @click="showAuthModal = true"
              >Como autenticamos →</button>
            </div>
          </div>

          <!-- 5. CTAs -->
          <div class="flex flex-col gap-2">
            <AppButton
              variant="primary"
              size="lg"
              class="w-full"
              :loading="buyingNow"
              :disabled="product.status === 'sold'"
              @click="buyNow"
            >
              {{ product.status === 'sold' ? 'Peça vendida' : 'Comprar agora' }}
            </AppButton>
            <AppButton
              v-if="product.status !== 'sold'"
              variant="secondary"
              size="lg"
              class="w-full"
              :loading="addingToCart"
              @click="addToCart"
            >
              Adicionar à sacola
            </AppButton>
            <button
              v-if="product.accepts_offer && product.status !== 'sold'"
              class="w-full py-2.5 text-sm font-medium text-center transition-all hover:underline"
              style="color: var(--color-accent); font-family: var(--font-ui)"
              @click="showOfferBox = !showOfferBox"
            >{{ showOfferBox ? 'Cancelar proposta' : 'Fazer proposta' }}</button>
          </div>

          <!-- OfferBox inline -->
          <Transition name="fade">
            <OfferBox
              v-if="showOfferBox && product"
              :product="product"
              @close="showOfferBox = false"
              @sent="showOfferBox = false"
            />
          </Transition>

          <!-- 6. Garantias -->
          <div class="border text-xs" style="border-color: var(--color-hairline); border-radius: var(--radius)">
            <div class="flex items-start gap-3 p-3">
              <span class="text-base shrink-0 leading-none mt-0.5">🔒</span>
              <div>
                <p class="font-semibold mb-0.5" style="color: var(--color-ink); font-family: var(--font-ui)">Pagamento protegido</p>
                <p style="color: var(--color-ink-muted); font-family: var(--font-ui); line-height: 1.5">O valor fica retido até você confirmar o recebimento da peça</p>
              </div>
            </div>
            <div class="flex items-start gap-3 p-3 border-t" style="border-color: var(--color-hairline)">
              <span class="text-base shrink-0 leading-none mt-0.5">↩</span>
              <div>
                <p class="font-semibold mb-0.5" style="color: var(--color-ink); font-family: var(--font-ui)">Devolução garantida</p>
                <p style="color: var(--color-ink-muted); font-family: var(--font-ui); line-height: 1.5">3 dias para devolver caso a peça não corresponda ao anúncio</p>
              </div>
            </div>
          </div>

          <!-- 7. Disponibilidade + favoritos -->
          <div class="flex items-center justify-between text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">
            <span>1 DISPONÍVEL · PEÇA ÚNICA</span>
            <span v-if="product.favorites_count">♡ {{ product.favorites_count }}</span>
          </div>

          <!-- 8. Card do vendedor -->
          <div
            v-if="product.seller"
            class="border p-4"
            style="border-color: var(--color-hairline); border-radius: var(--radius)"
          >
            <p class="text-[10px] uppercase tracking-widest font-bold mb-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Vendido por</p>
            <div class="flex items-center gap-3 mb-3">
              <div
                class="w-10 h-10 flex items-center justify-center text-base font-bold shrink-0"
                style="background-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-display)"
              >{{ product.seller.store_name?.[0] ?? '?' }}</div>
              <div class="min-w-0">
                <RouterLink
                  :to="{ name: 'store', params: { slug: product.seller.slug } }"
                  class="text-sm font-semibold hover:underline block truncate"
                  style="color: var(--color-ink); font-family: var(--font-ui)"
                >{{ product.seller.store_name }}</RouterLink>
                <p v-if="product.seller.bio" class="text-xs mt-0.5" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ product.seller.bio.length > 48 ? product.seller.bio.slice(0, 48) + '…' : product.seller.bio }}</p>
                <div class="flex items-center flex-wrap gap-x-2 mt-0.5">
                  <span v-if="product.seller.is_verified" class="text-xs" style="color: var(--color-verified); font-family: var(--font-ui)">✓ Verificado</span>
                  <span v-if="product.seller.rating_avg" class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">★ {{ Number(product.seller.rating_avg).toFixed(1) }}</span>
                  <span v-if="product.seller.sales_count" class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ product.seller.sales_count }} vendas</span>
                </div>
              </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
              <button
                class="flex items-center justify-center text-xs py-2.5 border transition-all hover:shadow-offset"
                style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
                @click="openProductChat"
              >Conversar</button>
              <RouterLink
                :to="{ name: 'store', params: { slug: product.seller.slug } }"
                class="flex items-center justify-center text-xs py-2.5 border transition-all hover:shadow-offset"
                style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
              >Ver loja</RouterLink>
            </div>
          </div>

          <!-- 9. Favoritar + Compartilhar -->
          <div class="flex gap-2">
            <button
              class="flex-1 flex items-center justify-center gap-1.5 text-xs py-2.5 border transition-all hover:shadow-offset"
              style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
              @click="toggleFavorite"
            >{{ isFavorited ? '♥' : '♡' }} Favoritar</button>
            <button
              class="flex-1 flex items-center justify-center gap-1.5 text-xs py-2.5 border transition-all hover:shadow-offset"
              style="border-color: var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
              @click="share"
            >↗ Compartilhar</button>
          </div>

        </div>
      </aside>
    </div>

    <!-- Barra de compra fixa no mobile -->
    <div
      class="md:hidden fixed bottom-0 left-0 right-0 z-30 p-3 hairline-t flex items-center gap-2"
      style="background-color: var(--color-surface)"
    >
      <div class="flex-1 min-w-0">
        <p class="font-display text-lg leading-none" style="color: var(--color-accent)">
          R$ {{ formatPrice(product.price) }}
        </p>
        <p class="text-[10px] mt-0.5" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          PIX R$ {{ formatPrice(product.price * 0.95) }}
        </p>
      </div>
      <AppButton
        variant="primary"
        :loading="buyingNow"
        :disabled="product.status === 'sold'"
        @click="buyNow"
      >{{ product.status === 'sold' ? 'Vendida' : 'Comprar' }}</AppButton>
      <AppButton variant="secondary" :loading="addingToCart" @click="addToCart">
        + Sacola
      </AppButton>
    </div>

    <!-- ── Descrição + Detalhes ── -->
    <div class="mt-12 hairline-t pt-10 grid md:grid-cols-2 gap-10">
      <div>
        <h2 class="font-display text-xl mb-4" style="color: var(--color-ink)">Sobre a peça</h2>
        <p class="text-sm leading-relaxed whitespace-pre-line" style="color: var(--color-ink); font-family: var(--font-ui)">{{ product.description }}</p>
      </div>
      <div v-if="product.attributes?.length">
        <h2 class="font-display text-xl mb-4" style="color: var(--color-ink)">Detalhes</h2>
        <dl class="flex flex-col gap-0">
          <div
            v-for="attr in product.attributes"
            :key="attr.key"
            class="flex items-center justify-between hairline-b py-2.5 text-sm"
          >
            <dt style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ attr.label }}</dt>
            <dd style="color: var(--color-ink); font-family: var(--font-mono)">{{ attr.value }}</dd>
          </div>
        </dl>
      </div>
    </div>

    <!-- Peças parecidas -->
    <section v-if="related.length" class="mt-14 hairline-t pt-10">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Peças parecidas</h2>
      <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-5">
        <ProductCard v-for="p in related.slice(0, 5)" :key="p.id" :product="p" />
      </div>
    </section>

    <div class="h-24 md:h-0" />
  </div>

  <!-- Modal: Como autenticamos -->
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="showAuthModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0" style="background: rgba(22,19,15,0.6)" @click="showAuthModal = false" />
        <div
          class="relative z-10 max-w-md w-full p-8 border"
          style="background-color: var(--color-surface); border-color: var(--color-hairline); border-radius: var(--radius); box-shadow: 8px 8px 0 var(--color-ink)"
        >
          <h2 class="font-display text-2xl mb-4" style="color: var(--color-ink)">Como autenticamos</h2>
          <ol class="flex flex-col gap-3 text-sm" style="color: var(--color-ink); font-family: var(--font-ui); line-height: 1.6">
            <li>1. Triagem por fotos de alta resolução — etiqueta, costuras e acabamentos.</li>
            <li>2. Revisão humana por curador especializado em marcas de luxo e streetwear.</li>
            <li>3. Verificação de serial, nota fiscal ou recibo quando disponíveis.</li>
            <li>4. Emissão de certificado digital vinculado ao lote.</li>
          </ol>
          <button
            class="mt-6 text-sm hover:underline"
            style="color: var(--color-accent); font-family: var(--font-ui)"
            @click="showAuthModal = false"
          >Fechar</button>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 200ms ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
