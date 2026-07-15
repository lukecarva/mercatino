<script setup>
import { ref, computed, onMounted, nextTick } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import ProductCard from '@/components/product/ProductCard.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { useSeo } from '@/lib/seo'
import api from '@/lib/api'
import { useAuthStore } from '@/stores/auth'
import { useFavoriteIds } from '@/composables/useFavoriteIds'

const router  = useRouter()
const auth    = useAuthStore()
const { favoriteIds } = useFavoriteIds()
const heroSearch = ref('')

onMounted(() => {
  useSeo({
    title: 'Marketplace — Brechó de Originais Autenticados',
    description: 'Peças de marca originais, autenticadas e certificadas. Gucci, Nike, Louis Vuitton e mais — com procedência garantida.',
  })
  loadProducts()
  loadFavorites()
})

function goSearch() {
  const q = heroSearch.value.trim()
  router.push(q ? { name: 'search', query: { q } } : { name: 'search' })
}

// Produtos
const newest = ref([])
const authenticated = ref([])
const loadingNewest = ref(true)
const loadingAuthenticated = ref(true)

async function loadProducts() {
  // Carrega em paralelo
  Promise.all([
    api.get('/products', { params: { sort: 'newest', per_page: 8 } })
      .then(r => { newest.value = r.data.data ?? r.data ?? [] })
      .catch(() => { newest.value = [] })
      .finally(() => { loadingNewest.value = false }),

    api.get('/products', { params: { authenticated: true, per_page: 4 } })
      .then(r => { authenticated.value = r.data.data ?? r.data ?? [] })
      .catch(() => { authenticated.value = [] })
      .finally(() => { loadingAuthenticated.value = false }),
  ])
}

const heroCategories = ref([])
api.get('/hero-categories').then(r => { heroCategories.value = r.data ?? [] }).catch(() => {})

const TRUST_SIGNALS = [
  { icon: '◉', text: 'Autenticidade certificada' },
  { icon: '⊙', text: 'Pagamento protegido' },
  { icon: '↩', text: 'Devolução em 3 dias' },
  { icon: '↗', text: 'Entrega para todo o Brasil' },
]

// ── Barra de marcas scrollável ──
const brandsBar       = ref(null)
const canScrollLeft   = ref(false)
const canScrollRight  = ref(false)

function updateBrandsArrows() {
  const el = brandsBar.value
  if (!el) return
  canScrollLeft.value  = el.scrollLeft > 2
  canScrollRight.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 2
}

function scrollBrandsBy(delta) {
  brandsBar.value?.scrollBy({ left: delta, behavior: 'smooth' })
}

function onBrandsWheel(e) {
  e.preventDefault()
  const d = e.deltaX !== 0 ? e.deltaX : e.deltaY
  brandsBar.value?.scrollBy({ left: d, behavior: 'auto' })
}

const brands           = ref([])
const favoriteBrandIds = ref(new Set())

const sortedBrands = computed(() => {
  const favs    = brands.value.filter(b => favoriteBrandIds.value.has(b.id))
  const others  = brands.value.filter(b => !favoriteBrandIds.value.has(b.id))
  return [...favs, ...others]
})

api.get('/brands')
  .then(r => { brands.value = r.data ?? []; nextTick(updateBrandsArrows) })
  .catch(() => {})

async function loadFavorites() {
  if (!auth.isAuthenticated) return
  try {
    const { data } = await api.get('/brands/favorites')
    favoriteBrandIds.value = new Set(data.data ?? [])
  } catch { /* ignora */ }
}

async function toggleFavorite(brand) {
  if (!auth.isAuthenticated) return
  const isFav = favoriteBrandIds.value.has(brand.id)
  const prev  = new Set(favoriteBrandIds.value)
  const next  = new Set(favoriteBrandIds.value)
  isFav ? next.delete(brand.id) : next.add(brand.id)
  favoriteBrandIds.value = next
  try {
    isFav
      ? await api.delete(`/brands/${brand.id}/favorite`)
      : await api.post(`/brands/${brand.id}/favorite`)
  } catch {
    favoriteBrandIds.value = prev
  }
}
</script>

<template>
  <main id="main-content">

    <!-- ══════════════════════════════════
         HERO — buyer search focus
    ══════════════════════════════════ -->
    <section style="background: var(--color-surface); border-bottom: 1px solid var(--color-hairline); padding: clamp(48px, 6vw, 80px) 0">
      <div class="container-tight" style="text-align: center">

        <!-- Eyebrow -->
        <p class="text-label" style="color: var(--color-ink-muted); margin-bottom: 16px">
          MODA ORIGINAL · AUTENTICIDADE GARANTIDA
        </p>

        <!-- Headline -->
        <h1 style="font-family: var(--font-display); font-size: clamp(28px, 4.5vw, 52px); letter-spacing: -0.02em; font-weight: 400; color: var(--color-ink); line-height: 1.1; margin-bottom: 32px; max-width: 600px; margin-left: auto; margin-right: auto">
          Encontre peças únicas<br>de marcas que você ama
        </h1>

        <!-- Search bar -->
        <form
          style="display: flex; align-items: stretch; max-width: 600px; margin: 0 auto 40px; border: 2px solid var(--color-ink); border-radius: var(--radius); overflow: hidden; background: var(--color-paper)"
          @submit.prevent="goSearch"
        >
          <input
            v-model="heroSearch"
            type="text"
            placeholder="Buscar por marca, modelo ou categoria..."
            style="flex: 1; padding: 15px 20px; font-size: 15px; background: transparent; outline: none; font-family: var(--font-ui); color: var(--color-ink); min-width: 0"
          />
          <button
            type="submit"
            style="padding: 15px 28px; background: var(--color-accent); color: var(--color-paper); font-family: var(--font-ui); font-size: 13px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; white-space: nowrap; border: none; cursor: pointer; flex-shrink: 0; transition: opacity 150ms"
          >
            BUSCAR
          </button>
        </form>

        <!-- Category shortcuts -->
        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; margin-bottom: 40px">
          <RouterLink
            v-for="cat in heroCategories"
            :key="cat.slug"
            :to="{ name: 'category', params: { slug: cat.slug } }"
            style="display: flex; flex-direction: column; align-items: center; gap: 8px; text-decoration: none; min-width: 68px"
          >
            <span
              style="width: 60px; height: 60px; background: var(--color-paper); border: 1px solid var(--color-hairline); border-radius: var(--radius); display: flex; align-items: center; justify-content: center; font-family: var(--font-mono); font-size: 12px; letter-spacing: 0.08em; color: var(--color-ink-muted); overflow: hidden"
              :style="cat.image ? { backgroundImage: `url(${cat.image})`, backgroundSize: 'cover', backgroundPosition: 'center' } : {}"
            >
              <template v-if="!cat.image">{{ cat.abbr }}</template>
            </span>
            <span style="font-family: var(--font-ui); font-size: 12px; font-weight: 500; color: var(--color-ink-muted)">{{ cat.name }}</span>
          </RouterLink>
        </div>

        <!-- Trust signals -->
        <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 20px 32px">
          <span
            v-for="s in TRUST_SIGNALS"
            :key="s.text"
            style="display: flex; align-items: center; gap: 6px; font-family: var(--font-ui); font-size: 13px; color: var(--color-ink-muted)"
          >
            <span style="font-family: var(--font-mono); font-size: 14px; color: var(--color-verified)">{{ s.icon }}</span>
            {{ s.text }}
          </span>
        </div>

      </div>
    </section>

    <!-- ══════════════════════════════════
         MARCAS
    ══════════════════════════════════ -->
    <section style="border-bottom: 1px solid var(--color-hairline); padding: 14px 0">
      <div class="container-tight" style="position: relative">

        <!-- Linha scrollável -->
        <div
          ref="brandsBar"
          class="flex items-center gap-2 overflow-x-auto"
          style="scrollbar-width: none; -webkit-overflow-scrolling: touch; padding: 0 32px"
          @scroll="updateBrandsArrows"
          @wheel.prevent="onBrandsWheel"
        >
          <span class="text-label text-ink-muted" style="white-space: nowrap; margin-right: 8px; flex-shrink: 0">MARCAS</span>
          <span
            v-for="brand in sortedBrands"
            :key="brand.slug"
            style="display: inline-flex; align-items: center; gap: 2px; flex-shrink: 0"
          >
            <RouterLink
              :to="{ name: 'brand', params: { slug: brand.slug } }"
              class="filter-chip"
              :class="{ 'filter-chip--favorited': favoriteBrandIds.has(brand.id) }"
              style="white-space: nowrap"
            >{{ brand.name }}</RouterLink>
            <button
              v-if="auth.isAuthenticated"
              @click="toggleFavorite(brand)"
              class="brand-fav-btn"
              :aria-label="favoriteBrandIds.has(brand.id) ? 'Remover dos favoritos' : 'Favoritar marca'"
            >{{ favoriteBrandIds.has(brand.id) ? '♥' : '♡' }}</button>
          </span>
        </div>

        <!-- Seta esquerda — aparece após scroll -->
        <div class="brands-fade brands-fade-l" :class="{ 'brands-fade--off': !canScrollLeft }" aria-hidden="true">
          <button class="brands-btn" @click="scrollBrandsBy(-220)" tabindex="-1" aria-label="Ver marcas anteriores">
            <svg width="6" height="10" viewBox="0 0 6 10" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="5 1 1 5 5 9"/></svg>
          </button>
        </div>

        <!-- Seta direita — aparece quando há overflow -->
        <div class="brands-fade brands-fade-r" :class="{ 'brands-fade--off': !canScrollRight }" aria-hidden="true">
          <button class="brands-btn" @click="scrollBrandsBy(220)" tabindex="-1" aria-label="Ver mais marcas">
            <svg width="6" height="10" viewBox="0 0 6 10" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 1 5 5 1 9"/></svg>
          </button>
        </div>

      </div>
    </section>

    <!-- ══════════════════════════════════
         RECÉM-CHEGADOS
    ══════════════════════════════════ -->
    <section style="padding: clamp(40px, 5vw, 72px) 0; border-bottom: 1px solid var(--color-hairline)">
      <div class="container-tight">
        <div class="flex items-baseline justify-between" style="margin-bottom: 32px">
          <h2 style="font-family: var(--font-display); font-size: clamp(22px, 3vw, 32px); letter-spacing: -0.02em; font-weight: 400; color: var(--color-ink)">
            Recém-chegados
          </h2>
          <RouterLink :to="{ name: 'search', query: { sort: 'newest' } }" style="font-family: var(--font-ui); font-size: 12px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--color-ink-muted)">
            Ver todos →
          </RouterLink>
        </div>

        <!-- Skeleton enquanto carrega -->
        <div v-if="loadingNewest" class="grid grid-cols-2 md:grid-cols-4 gap-5">
          <div v-for="i in 8" :key="i" class="flex flex-col gap-2">
            <AppSkeleton height="240px" />
            <AppSkeleton height="12px" width="60%" />
            <AppSkeleton height="16px" width="40%" />
          </div>
        </div>

        <!-- Produtos reais -->
        <div v-else-if="newest.length" class="grid grid-cols-2 md:grid-cols-4 gap-5">
          <ProductCard v-for="product in newest" :key="product.id" :product="product" :initial-favorited="favoriteIds.has(product.id)" />
        </div>

        <!-- Estado vazio -->
        <div v-else class="py-16 text-center">
          <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Nenhuma peça disponível no momento.
            <RouterLink :to="{ name: 'seller-listing-new' }" style="color: var(--color-accent); text-decoration: underline">
              Seja o primeiro a anunciar →
            </RouterLink>
          </p>
        </div>
      </div>
    </section>

    <!-- ══════════════════════════════════
         AUTENTICADOS
    ══════════════════════════════════ -->
    <section style="padding: clamp(40px, 5vw, 72px) 0; border-bottom: 1px solid var(--color-hairline)">
      <div class="container-tight">
        <div class="flex items-end justify-between" style="margin-bottom: 32px">
          <div>
            <p class="text-label" style="color: var(--color-verified); margin-bottom: 8px; display: flex; align-items: center; gap: 6px">
              <span style="display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; border: 1.5px solid var(--color-verified); border-radius: 50%; font-size: 9px">✓</span>
              CURADORIA
            </p>
            <h2 style="font-family: var(--font-display); font-size: clamp(22px, 3vw, 32px); letter-spacing: -0.02em; font-weight: 400; color: var(--color-ink)">
              Autenticados por especialistas
            </h2>
          </div>
          <RouterLink :to="{ name: 'search', query: { authenticated: 'true' } }" style="font-family: var(--font-ui); font-size: 12px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: var(--color-ink-muted)">
            Ver todos →
          </RouterLink>
        </div>

        <!-- Skeleton -->
        <div v-if="loadingAuthenticated" class="grid grid-cols-2 md:grid-cols-4 gap-5">
          <div v-for="i in 4" :key="i" class="flex flex-col gap-2">
            <AppSkeleton height="240px" />
            <AppSkeleton height="12px" width="60%" />
            <AppSkeleton height="16px" width="40%" />
          </div>
        </div>

        <!-- Produtos reais -->
        <div v-else-if="authenticated.length" class="grid grid-cols-2 md:grid-cols-4 gap-5">
          <ProductCard v-for="product in authenticated" :key="product.id" :product="product" :initial-favorited="favoriteIds.has(product.id)" />
        </div>

        <!-- Estado vazio -->
        <div v-else class="py-16 text-center">
          <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Nenhuma peça autenticada disponível no momento.
          </p>
        </div>
      </div>
    </section>

    <!-- ══════════════════════════════════
         TRÊS PILARES
    ══════════════════════════════════ -->
    <section style="padding: clamp(40px, 5vw, 72px) 0">
      <div class="container-editorial">
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); border: 1px solid var(--color-hairline); border-radius: var(--radius); overflow: hidden">
          <div
            v-for="(item, i) in [
              { icon: '◉', title: 'Curadoria humana', text: 'Cada peça é revisada por especialistas em moda e autenticidade antes de entrar no catálogo.' },
              { icon: '⊙', title: 'Pagamento protegido', text: 'O dinheiro só é liberado ao vendedor após você confirmar o recebimento. Sem risco.' },
              { icon: '↗', title: 'Código de procedência', text: 'Todo lote recebe um código único rastreável. Transparência total em cada transação.' },
            ]"
            :key="i"
            :style="`padding: clamp(24px, 3vw, 40px); background: var(--color-surface); ${i < 2 ? 'border-right: 1px solid var(--color-hairline)' : ''}`"
          >
            <p style="font-family: var(--font-mono); font-size: 24px; color: var(--color-ink-muted); margin-bottom: 16px; line-height: 1">{{ item.icon }}</p>
            <p style="font-family: var(--font-display); font-size: 18px; letter-spacing: -0.01em; color: var(--color-ink); margin-bottom: 8px">{{ item.title }}</p>
            <p style="font-family: var(--font-ui); font-size: 13px; line-height: 1.65; color: var(--color-ink-muted)">{{ item.text }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- Bottom nav spacer mobile -->
    <div style="height: 72px" class="md:hidden" />
  </main>
</template>

<style scoped>
/* ── Barra de marcas: setas e gradientes ── */
.brands-fade {
  position: absolute;
  top: 0;
  bottom: 0;
  width: 60px;
  display: flex;
  align-items: center;
  pointer-events: none;
  transition: opacity 150ms ease;
  z-index: 1;
}
.brands-fade--off {
  opacity: 0;
  pointer-events: none !important;
}

.brands-fade-l {
  left: 0;
  justify-content: flex-start;
  background: linear-gradient(to left, transparent, var(--color-paper) 65%);
}
.brands-fade-r {
  right: 0;
  justify-content: flex-end;
  background: linear-gradient(to right, transparent, var(--color-paper) 65%);
}

.brands-btn {
  pointer-events: all;
  background: var(--color-paper);
  border: 1px solid var(--color-hairline);
  border-radius: 9999px;
  width: 26px;
  height: 26px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  color: var(--color-ink-muted);
  transition: color 100ms ease, border-color 100ms ease;
  flex-shrink: 0;
}
.brands-btn:hover {
  color: var(--color-ink);
  border-color: var(--color-ink);
}

.brand-fav-btn {
  background: none;
  border: none;
  padding: 0 2px;
  font-size: 11px;
  line-height: 1;
  cursor: pointer;
  color: var(--color-ink-muted);
  transition: color 100ms ease;
  flex-shrink: 0;
}
.brand-fav-btn:hover { color: var(--color-accent); }
</style>
