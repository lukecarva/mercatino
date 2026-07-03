<script setup>
import { ref, watch, onMounted } from 'vue'
import { RouterLink, useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useSearchStore } from '@/stores/search'
import { useNotificationsStore } from '@/stores/notifications'
import { useChatStore } from '@/stores/chat'
import api from '@/lib/api'

const auth        = useAuthStore()
const cart        = useCartStore()
const notif       = useNotificationsStore()
const chatStore   = useChatStore()
const searchStore = useSearchStore()
const router      = useRouter()
const route       = useRoute()

const searchQuery = ref(searchStore.query)

function submitSearch() {
  if (!searchQuery.value.trim()) return
  searchStore.setQuery(searchQuery.value.trim())
  router.push({ name: 'search', query: { q: searchQuery.value.trim() } })
}

const categories = ref([])
onMounted(async () => {
  try {
    const r = await api.get('/categories')
    categories.value = (r.data ?? []).filter(c => c.slug)
  } catch { /* silently fallback to empty */ }
})

// ── Mega menu (desktop) ────────────────────────────────
const activeCategory = ref(null)
let closeTimer = null

function openMenu(cat) {
  clearTimeout(closeTimer)
  activeCategory.value = cat
}

function closeMenu() {
  closeTimer = setTimeout(() => { activeCategory.value = null }, 180)
}

function keepMenu() {
  clearTimeout(closeTimer)
}

function navigate() {
  clearTimeout(closeTimer)
  activeCategory.value = null
  mobileMenuOpen.value = false
}

// ── Menu mobile (drawer) ───────────────────────────────
const mobileMenuOpen  = ref(false)
const expandedCat     = ref(null)

function toggleMobileMenu() {
  mobileMenuOpen.value = !mobileMenuOpen.value
}

function closeMobileMenu() {
  mobileMenuOpen.value = false
}

function toggleCat(cat) {
  expandedCat.value = expandedCat.value?.slug === cat.slug ? null : cat
}

// Scroll lock when drawer is open
watch(mobileMenuOpen, (open) => {
  document.body.style.overflow = open ? 'hidden' : ''
})
</script>

<template>
  <header
    id="site-header"
    class="sticky top-0 z-40 hairline-b"
    style="background-color: var(--color-surface)"
  >

    <!-- ── DESKTOP ── -->
    <div class="hidden md:block">

      <!-- Linha superior — grid [logo | busca centralizada | ações] -->
      <div
        class="container-tight items-center gap-6"
        style="display: grid; grid-template-columns: auto 1fr auto; height: 60px"
      >

        <!-- Logo -->
        <RouterLink
          to="/"
          class="shrink-0 leading-none"
          style="font-family: var(--font-display); font-size: 20px; letter-spacing: -0.03em; color: var(--color-ink); font-weight: 400; white-space: nowrap"
        >Mercatino</RouterLink>

        <!-- Busca -->
        <div class="flex justify-center px-2">
          <form class="w-full max-w-[480px]" @submit.prevent="submitSearch">
            <div
              class="flex items-stretch"
              style="border: 1.5px solid var(--color-ink); border-radius: var(--radius); overflow: hidden"
            >
              <input
                v-model="searchQuery"
                type="search"
                placeholder="Buscar marca, peça ou estilo…"
                class="flex-1 min-w-0 outline-none bg-transparent px-3"
                style="font-family: var(--font-ui); font-size: 13px; color: var(--color-ink); height: 36px"
              />
              <button
                type="submit"
                class="search-btn"
                style="padding: 0 16px; background: var(--color-ink); color: var(--color-paper); font-family: var(--font-ui); font-size: 11px; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; border: none; cursor: pointer; white-space: nowrap"
              >Buscar</button>
            </div>
          </form>
        </div>

        <!-- Ações -->
        <nav class="flex items-center gap-3 shrink-0">
          <RouterLink
            :to="auth.isSeller ? { name: 'seller-listings' } : { name: 'plans' }"
            class="nav-cta"
            style="display: inline-flex; align-items: center; padding: 6px 14px; background: var(--color-ink); color: var(--color-paper); font-family: var(--font-ui); font-size: 11px; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; border-radius: var(--radius); white-space: nowrap"
          >Vender</RouterLink>

          <div style="width: 1px; height: 16px; background: var(--color-hairline); flex-shrink: 0" />

          <template v-if="auth.isAuthenticated">
            <RouterLink :to="{ name: 'messages' }" class="relative nav-link" style="font-family: var(--font-ui); font-size: 12px; font-weight: 500; color: var(--color-ink-muted)" aria-label="Mensagens">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <path d="M15 3H3a1 1 0 0 0-1 1v8a1 1 0 0 0 1 1h3.5l2.5 2 2.5-2H15a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1Z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
              </svg>
              <span v-if="chatStore.totalUnread > 0" class="absolute" style="top: -4px; right: -5px; min-width: 14px; height: 14px; background: var(--color-accent); color: var(--color-paper); border-radius: 9999px; font-family: var(--font-mono); font-size: 9px; font-weight: 700; padding: 0 3px; display: flex; align-items: center; justify-content: center">{{ chatStore.totalUnread > 9 ? '9+' : chatStore.totalUnread }}</span>
            </RouterLink>

            <RouterLink :to="{ name: 'account-orders' }" class="nav-link" style="font-family: var(--font-ui); font-size: 12px; font-weight: 500; color: var(--color-ink-muted)" aria-label="Conta">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.2"/>
                <path d="M2.5 16c0-3.59 2.91-6 6.5-6s6.5 2.41 6.5 6" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
              </svg>
            </RouterLink>
          </template>

          <RouterLink v-else :to="{ name: 'login' }" class="flex items-center gap-1.5 nav-link" style="font-family: var(--font-ui); font-size: 12px; font-weight: 400; color: var(--color-ink); white-space: nowrap">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <circle cx="9" cy="6" r="3" stroke="currentColor" stroke-width="1.2"/>
              <path d="M2.5 16c0-3.59 2.91-6 6.5-6s6.5 2.41 6.5 6" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
            </svg>
            <span>Entrar</span>
          </RouterLink>

          <RouterLink :to="{ name: 'cart' }" class="relative flex items-center gap-1.5 nav-link" style="font-family: var(--font-ui); font-size: 12px; font-weight: 400; color: var(--color-ink); white-space: nowrap" aria-label="Sacola">
            <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
              <rect x="2.5" y="5.5" width="13" height="11" rx="1" stroke="currentColor" stroke-width="1.2"/>
              <path d="M6 7V5a3 3 0 0 1 6 0v2" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
            </svg>
            <span>Sacola</span>
            <span v-if="cart.totalItems > 0" style="background: var(--color-accent); color: var(--color-paper); border-radius: 9999px; font-family: var(--font-mono); font-size: 10px; font-weight: 700; padding: 0 5px; line-height: 1.6">{{ cart.totalItems }}</span>
          </RouterLink>
        </nav>
      </div>

      <!-- Linha de categorias -->
      <div class="hairline-t" @mouseleave="closeMenu">
        <div class="container-tight flex items-center overflow-x-auto" style="height: 36px; scrollbar-width: none; gap: 0">
          <RouterLink
            v-for="cat in categories"
            :key="cat.slug"
            :to="{ name: 'category', params: { slug: cat.slug } }"
            class="cat-link shrink-0 whitespace-nowrap px-3"
            style="font-family: var(--font-ui); font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; height: 36px; display: inline-flex; align-items: center"
            :style="activeCategory?.slug === cat.slug || route.params?.slug === cat.slug
              ? 'color: var(--color-ink); border-bottom: 2px solid var(--color-ink)'
              : 'color: var(--color-ink-muted); border-bottom: 2px solid transparent'"
            @mouseenter="openMenu(cat)"
            @click="navigate"
          ><template v-if="cat.icon">{{ cat.icon }}&thinsp;</template>{{ cat.name }}</RouterLink>

          <div class="flex-1" @mouseenter="closeMenu" />

          <RouterLink
            :to="{ name: 'search', query: { authenticated: 'true' } }"
            class="shrink-0 flex items-center gap-1 px-3"
            style="font-family: var(--font-ui); font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: var(--color-verified); height: 36px"
            @mouseenter="closeMenu"
          >✓ Autenticados</RouterLink>
        </div>
      </div>
    </div>

    <!-- ── MEGA MENU (desktop) ─────────────────────────── -->
    <Transition name="mega">
      <div
        v-if="activeCategory"
        class="mega-menu hidden md:flex"
        @mouseenter="keepMenu"
        @mouseleave="closeMenu"
        role="navigation"
        :aria-label="`Submenu de ${activeCategory.name}`"
      >
        <div class="container-tight w-full">
          <div class="mega-inner">
            <RouterLink :to="{ name: 'category', params: { slug: activeCategory.slug } }" class="mega-hero" @click="navigate">
              <img v-if="activeCategory.image" :src="activeCategory.image" :alt="activeCategory.name" class="mega-hero-img" />
              <div v-else class="mega-hero-fallback"><span>{{ activeCategory.name.charAt(0) }}</span></div>
              <div class="mega-hero-overlay">
                <span class="mega-hero-name">{{ activeCategory.name }}</span>
                <span class="mega-hero-cta">Ver todos →</span>
              </div>
            </RouterLink>

            <div class="mega-aside">
              <template v-if="activeCategory.children?.length">
                <p class="mega-section-label">Subcategorias</p>
                <div class="mega-children">
                  <RouterLink
                    v-for="child in activeCategory.children"
                    :key="child.slug"
                    :to="{ name: 'category', params: { slug: child.slug } }"
                    class="mega-child"
                    @click="navigate"
                  >
                    <span class="mega-child-name">{{ child.name }}</span>
                    <span class="mega-child-arrow" aria-hidden="true">→</span>
                  </RouterLink>
                </div>
              </template>
              <template v-else>
                <p class="mega-section-label">Explorar categoria</p>
                <p class="mega-empty-hint">Navegue pelos produtos de {{ activeCategory.name }} ou use a busca para refinar.</p>
              </template>
              <div class="mega-footer">
                <RouterLink :to="{ name: 'category', params: { slug: activeCategory.slug } }" class="mega-browse-all" @click="navigate">Ver todos em {{ activeCategory.name }} →</RouterLink>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Transition>

    <!-- ── MOBILE header bar ── -->
    <div class="md:hidden">
      <div class="flex items-center gap-3 px-4" style="height: 52px">

        <RouterLink
          to="/"
          class="shrink-0"
          style="font-family: var(--font-display); font-size: 18px; letter-spacing: -0.02em; color: var(--color-ink)"
        >Mercatino</RouterLink>

        <form class="flex-1" @submit.prevent="submitSearch">
          <input
            v-model="searchQuery"
            type="search"
            placeholder="Buscar…"
            class="w-full outline-none"
            style="height: 34px; padding: 0 12px; font-family: var(--font-ui); font-size: 13px; color: var(--color-ink); background: var(--color-paper); border: 1px solid var(--color-hairline); border-radius: var(--radius)"
          />
        </form>

        <RouterLink
          v-if="!auth.isAuthenticated"
          :to="{ name: 'login' }"
          class="shrink-0 text-xs font-semibold"
          style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        >Entrar</RouterLink>

        <!-- Hamburguer -->
        <button
          class="shrink-0 hamburger-btn"
          :class="{ 'is-open': mobileMenuOpen }"
          aria-label="Menu de categorias"
          @click="toggleMobileMenu"
        >
          <span class="bar" />
          <span class="bar" />
          <span class="bar" />
        </button>

      </div>
    </div>

  </header>

  <!-- ── MOBILE DRAWER (teleported to body) ── -->
  <Teleport to="body">

    <!-- Backdrop -->
    <Transition name="drawer-bd">
      <div
        v-if="mobileMenuOpen"
        class="md:hidden"
        style="position: fixed; inset: 0; z-index: 49; background: rgba(22,19,15,0.5)"
        @click="closeMobileMenu"
      />
    </Transition>

    <!-- Painel -->
    <Transition name="drawer-slide">
      <nav
        v-if="mobileMenuOpen"
        class="md:hidden"
        style="position: fixed; top: 0; left: 0; bottom: 0; z-index: 50; width: min(88vw, 340px); background: var(--color-surface); display: flex; flex-direction: column; overflow: hidden"
        aria-label="Menu de categorias"
      >

        <!-- Cabeçalho do drawer -->
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0 20px; height: 56px; border-bottom: 1px solid var(--color-hairline); flex-shrink: 0">
          <span style="font-family: var(--font-ui); font-size: 10px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase; color: var(--color-ink-muted)">Categorias</span>
          <button
            style="display: flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: transparent; border: 1px solid var(--color-hairline); border-radius: var(--radius); cursor: pointer; color: var(--color-ink-muted)"
            aria-label="Fechar menu"
            @click="closeMobileMenu"
          >
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
              <path d="M1 1l12 12M13 1L1 13"/>
            </svg>
          </button>
        </div>

        <!-- Lista de categorias -->
        <div style="flex: 1; overflow-y: auto; padding: 8px 0">

          <div
            v-for="cat in categories"
            :key="cat.slug"
          >
            <!-- Linha da categoria raiz -->
            <div
              style="display: flex; align-items: center; border-bottom: 1px solid var(--color-hairline)"
              :style="expandedCat?.slug === cat.slug ? 'background: var(--color-paper)' : ''"
            >
              <RouterLink
                :to="{ name: 'category', params: { slug: cat.slug } }"
                style="flex: 1; display: flex; align-items: center; gap: 10px; padding: 14px 20px; font-family: var(--font-ui); font-size: 13px; font-weight: 600; color: var(--color-ink); text-decoration: none; text-transform: uppercase; letter-spacing: 0.06em"
                @click="navigate"
              >
                <span v-if="cat.icon" style="font-size: 16px; line-height: 1">{{ cat.icon }}</span>
                {{ cat.name }}
              </RouterLink>

              <!-- Seta expand — só se tiver filhos -->
              <button
                v-if="cat.children?.length"
                style="flex-shrink: 0; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; background: transparent; border: none; cursor: pointer; color: var(--color-ink-muted)"
                :aria-label="expandedCat?.slug === cat.slug ? 'Recolher' : 'Expandir'"
                @click="toggleCat(cat)"
              >
                <svg
                  width="12" height="12" viewBox="0 0 12 12" fill="none"
                  stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                  :style="expandedCat?.slug === cat.slug ? 'transform: rotate(180deg)' : ''"
                  style="transition: transform 220ms ease"
                >
                  <polyline points="2 4 6 8 10 4"/>
                </svg>
              </button>
            </div>

            <!-- Subcategorias expansíveis -->
            <Transition name="sub-expand">
              <div
                v-if="expandedCat?.slug === cat.slug && cat.children?.length"
                style="background: var(--color-paper)"
              >
                <RouterLink
                  v-for="child in cat.children"
                  :key="child.slug"
                  :to="{ name: 'category', params: { slug: child.slug } }"
                  style="display: flex; align-items: center; justify-content: space-between; padding: 11px 20px 11px 46px; border-bottom: 1px solid var(--color-hairline); font-family: var(--font-ui); font-size: 13px; font-weight: 400; color: var(--color-ink-muted); text-decoration: none"
                  class="subcat-link"
                  @click="navigate"
                >
                  {{ child.name }}
                  <svg width="10" height="10" viewBox="0 0 10 10" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.35; flex-shrink: 0">
                    <polyline points="3 1 7 5 3 9"/>
                  </svg>
                </RouterLink>
              </div>
            </Transition>

          </div>

          <!-- Link autenticados -->
          <RouterLink
            :to="{ name: 'search', query: { authenticated: 'true' } }"
            style="display: flex; align-items: center; gap: 8px; padding: 16px 20px; font-family: var(--font-ui); font-size: 12px; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; color: var(--color-verified); text-decoration: none; border-bottom: 1px solid var(--color-hairline)"
            @click="navigate"
          >
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 16px; height: 16px; border: 1.5px solid var(--color-verified); border-radius: 50%; font-size: 9px">✓</span>
            Autenticados
          </RouterLink>

        </div>

        <!-- Rodapé do drawer -->
        <div style="padding: 16px 20px; border-top: 1px solid var(--color-hairline); flex-shrink: 0">
          <RouterLink
            :to="auth.isSeller ? { name: 'seller-listings' } : { name: 'plans' }"
            style="display: flex; align-items: center; justify-content: center; width: 100%; padding: 12px; background: var(--color-ink); color: var(--color-paper); font-family: var(--font-ui); font-size: 12px; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase; border-radius: var(--radius); text-decoration: none"
            @click="navigate"
          >Vender agora</RouterLink>
        </div>

      </nav>
    </Transition>

  </Teleport>
</template>

<style scoped>
/* ── Header links ── */
.search-btn:hover { opacity: 0.85; }
.nav-cta:hover    { opacity: 0.85; }
.nav-link:hover   { opacity: 0.7; }
.cat-link:hover   { color: var(--color-ink) !important; }

/* ── Hamburguer ── */
.hamburger-btn {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 5px;
  width: 32px;
  height: 32px;
  padding: 0;
  background: transparent;
  border: none;
  cursor: pointer;
}

.bar {
  display: block;
  height: 1.5px;
  background: var(--color-ink);
  border-radius: 2px;
  transform-origin: center;
  transition: transform 220ms ease, opacity 220ms ease, width 220ms ease;
}

.hamburger-btn .bar:nth-child(1) { width: 20px; }
.hamburger-btn .bar:nth-child(2) { width: 14px; }
.hamburger-btn .bar:nth-child(3) { width: 20px; }

.hamburger-btn.is-open .bar:nth-child(1) {
  width: 18px;
  transform: translateY(6.5px) rotate(45deg);
}
.hamburger-btn.is-open .bar:nth-child(2) {
  opacity: 0;
  transform: scaleX(0);
}
.hamburger-btn.is-open .bar:nth-child(3) {
  width: 18px;
  transform: translateY(-6.5px) rotate(-45deg);
}

/* ── Subcategoria hover ── */
.subcat-link:hover {
  color: var(--color-ink) !important;
  background: rgba(0,0,0,0.03);
}

/* ── Drawer backdrop ── */
.drawer-bd-enter-active,
.drawer-bd-leave-active { transition: opacity 250ms ease; }
.drawer-bd-enter-from,
.drawer-bd-leave-to     { opacity: 0; }

/* ── Drawer slide ── */
.drawer-slide-enter-active { transition: transform 280ms cubic-bezier(0.32, 0.72, 0, 1); }
.drawer-slide-leave-active { transition: transform 220ms cubic-bezier(0.32, 0.72, 0, 1); }
.drawer-slide-enter-from,
.drawer-slide-leave-to     { transform: translateX(-100%); }

/* ── Subcategorias expand ── */
.sub-expand-enter-active { transition: opacity 180ms ease, max-height 260ms cubic-bezier(0.4, 0, 0.2, 1); max-height: 600px; }
.sub-expand-leave-active { transition: opacity 140ms ease, max-height 200ms cubic-bezier(0.4, 0, 0.2, 1); }
.sub-expand-enter-from   { opacity: 0; max-height: 0; }
.sub-expand-leave-to     { opacity: 0; max-height: 0; overflow: hidden; }

/* ════════════════════════════════════════════
   MEGA MENU (desktop)
   ════════════════════════════════════════════ */

.mega-menu {
  position: absolute;
  left: 0; right: 0; top: 100%;
  background-color: var(--color-surface);
  border-bottom: 1px solid var(--color-hairline);
  box-shadow: 0 16px 48px rgba(22, 19, 15, 0.13);
  z-index: 50;
  align-items: stretch;
}

.mega-inner {
  display: grid;
  grid-template-columns: 220px 1fr;
  height: 300px;
  border: 1px solid var(--color-hairline);
  border-top: none;
  overflow: hidden;
}

.mega-hero {
  position: relative; display: block; overflow: hidden;
  background-color: var(--color-ink); text-decoration: none; flex-shrink: 0;
}
.mega-hero-img {
  position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover;
  opacity: 0.8; transition: opacity 300ms ease, transform 500ms ease;
}
.mega-hero:hover .mega-hero-img { opacity: 0.6; transform: scale(1.05); }
.mega-hero-fallback {
  position: absolute; inset: 0; display: flex; align-items: center; justify-content: center;
  font-family: var(--font-display); font-size: 96px; font-weight: 400; letter-spacing: -0.04em;
  color: var(--color-paper); opacity: 0.12; user-select: none;
}
.mega-hero-overlay {
  position: absolute; inset: 0; display: flex; flex-direction: column;
  justify-content: flex-end; padding: 20px 18px;
  background: linear-gradient(to top, rgba(22,19,15,0.9) 0%, rgba(22,19,15,0.4) 55%, transparent 100%);
}
.mega-hero-name {
  display: block; font-family: var(--font-display); font-size: 20px; font-weight: 400;
  letter-spacing: -0.02em; line-height: 1.1; color: var(--color-paper); margin-bottom: 6px;
}
.mega-hero-cta {
  display: block; font-family: var(--font-ui); font-size: 10px; font-weight: 700;
  letter-spacing: 0.1em; text-transform: uppercase; color: rgba(243,240,233,0.55);
  transition: color 150ms ease;
}
.mega-hero:hover .mega-hero-cta { color: rgba(243,240,233,0.9); }

.mega-aside {
  display: flex; flex-direction: column; padding: 20px 24px 16px;
  border-left: 1px solid var(--color-hairline); overflow: hidden;
}
.mega-section-label {
  font-family: var(--font-ui); font-size: 10px; font-weight: 700; letter-spacing: 0.14em;
  text-transform: uppercase; color: var(--color-ink-muted); margin-bottom: 10px; flex-shrink: 0;
}
.mega-children {
  display: grid; grid-template-columns: repeat(auto-fill, minmax(155px, 1fr));
  align-content: start; flex: 1; overflow-y: auto; scrollbar-width: none; gap: 0; column-gap: 0;
}
.mega-child {
  display: flex; align-items: center; justify-content: space-between;
  padding: 9px 12px 9px 0; border-bottom: 1px solid var(--color-hairline);
  font-family: var(--font-ui); font-size: 13px; font-weight: 500;
  color: var(--color-ink-muted); text-decoration: none; transition: color 100ms ease; cursor: pointer;
}
.mega-child:hover { color: var(--color-ink); }
.mega-child-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.mega-child-arrow {
  opacity: 0; font-size: 11px; color: var(--color-ink-muted);
  transform: translateX(-6px); transition: opacity 120ms ease, transform 120ms ease;
  flex-shrink: 0; margin-left: 6px;
}
.mega-child:hover .mega-child-arrow { opacity: 1; transform: translateX(0); }
.mega-empty-hint { font-family: var(--font-ui); font-size: 13px; color: var(--color-ink-muted); line-height: 1.55; flex: 1; }
.mega-footer { margin-top: auto; padding-top: 14px; border-top: 1px solid var(--color-hairline); flex-shrink: 0; }
.mega-browse-all {
  font-family: var(--font-ui); font-size: 11px; font-weight: 700; letter-spacing: 0.06em;
  text-transform: uppercase; color: var(--color-ink-muted); text-decoration: none; transition: color 100ms ease;
}
.mega-browse-all:hover { color: var(--color-ink); }

.mega-enter-active { transition: opacity 140ms ease, transform 140ms ease; }
.mega-leave-active { transition: opacity 110ms ease, transform 110ms ease; }
.mega-enter-from, .mega-leave-to { opacity: 0; transform: translateY(-6px); }
</style>
