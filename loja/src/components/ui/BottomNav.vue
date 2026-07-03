<script setup>
import { ref, computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useChatStore } from '@/stores/chat'

const route     = useRoute()
const auth      = useAuthStore()
const cart      = useCartStore()
const chatStore = useChatStore()

// ── Radial FAB ─────────────────────────────────────────────────────────────
const fabOpen = ref(false)
const FAB_R   = 72
const LIFT_PX = 20   // how many px the button rises when the FAB is open

function toggleFab() { fabOpen.value = !fabOpen.value }
function closeFab()  { fabOpen.value = false }

/**
 * 4 items spread across the upper semicircle at 150°, 110°, 70°, 30°.
 * Chats moved from main bar into the FAB so the bar stays at 4 items + button.
 */
const arcItems = computed(() => [
  {
    angle: 150, r: 80,   // outer-left
    icon:  '♡', label: 'Favoritos',
    to:    auth.isAuthenticated ? { name: 'account-favorites' } : { name: 'login' },
  },
  {
    angle: 110, r: 100,  // top-left — larger r pushes it higher
    icon:  '✉', label: 'Chats',
    to:    auth.isAuthenticated ? { name: 'messages' } : { name: 'login' },
    badge: chatStore.totalUnread,
  },
  {
    angle: 70, r: 100,   // top-right
    icon:  '+', label: auth.isSeller ? 'Anunciar' : 'Vender',
    to:    auth.isSeller ? { name: 'seller-listing-new' } : { name: 'become-seller' },
  },
  {
    angle: 30, r: 80,    // outer-right
    icon:  '☰', label: auth.isSeller ? 'Painel' : 'Pedidos',
    to:    auth.isSeller
      ? { name: 'seller-dashboard' }
      : auth.isAuthenticated ? { name: 'account-orders' } : { name: 'login' },
  },
])

function arcStyle(angle, r, idx) {
  const rad = (angle * Math.PI) / 180
  const x   = Math.cos(rad) * r
  const y   = -Math.sin(rad) * r
  const delay = fabOpen.value
    ? idx * 35
    : (arcItems.value.length - 1 - idx) * 25

  if (fabOpen.value) {
    // Open: items expand from the button's lifted centre (LIFT_PX above container mid)
    return {
      position: 'absolute', top: '50%', left: '50%',
      transform: `translate(calc(-50% + ${x.toFixed(1)}px), calc(-50% - ${LIFT_PX}px + ${y.toFixed(1)}px))`,
      opacity: '1', pointerEvents: 'auto', transitionDelay: `${delay}ms`,
    }
  }
  // Closed: items collapse to the button's resting centre (no lift)
  return {
    position: 'absolute', top: '50%', left: '50%',
    transform: 'translate(-50%, -50%) scale(0.2)',
    opacity: '0', pointerEvents: 'none', transitionDelay: `${delay}ms`,
  }
}
</script>

<template>
  <!-- Backdrop -->
  <Transition name="fab-bd">
    <div
      v-if="fabOpen"
      class="fixed inset-0 z-[39]"
      style="background: rgba(22,19,15,0.4)"
      @click="closeFab"
    />
  </Transition>

  <nav
    class="md:hidden fixed bottom-0 left-0 right-0 z-40 hairline-t flex items-center justify-around px-2 pb-safe"
    style="background-color: var(--color-surface); height: 60px; overflow: visible"
  >
    <!-- ── Início ─────────────────────────────────────────────────────────── -->
    <RouterLink
      :to="{ name: 'home' }"
      class="flex flex-col items-center gap-0.5 text-xs py-2 px-3"
      :style="route.name === 'home' ? 'color:var(--color-accent)' : 'color:var(--color-ink-muted)'"
    >
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
        <path d="M3 12L12 3L21 12"/>
        <path d="M5 10v9a1 1 0 001 1h4v-5h4v5h4a1 1 0 001-1v-9"/>
      </svg>
      <span style="font-family:var(--font-ui)">Início</span>
    </RouterLink>

    <!-- ── Buscar ──────────────────────────────────────────────────────────── -->
    <RouterLink
      :to="{ name: 'search' }"
      class="flex flex-col items-center gap-0.5 text-xs py-2 px-3"
      :style="route.name === 'search' ? 'color:var(--color-accent)' : 'color:var(--color-ink-muted)'"
    >
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
        <circle cx="11" cy="11" r="7"/>
        <path d="M16.5 16.5L21 21"/>
      </svg>
      <span style="font-family:var(--font-ui)">Buscar</span>
    </RouterLink>

    <!-- ── FAB radial ──────────────────────────────────────────────────────── -->
    <div
      class="relative flex items-center justify-center"
      style="height:60px; width:60px"
    >
      <!-- Arc items -->
      <RouterLink
        v-for="(item, i) in arcItems"
        :key="item.label"
        :to="item.to"
        class="flex flex-col items-center gap-1 transition-[transform,opacity] duration-300"
        style="transition-timing-function: cubic-bezier(0.34,1.56,0.64,1)"
        :style="arcStyle(item.angle, item.r, i)"
        @click="closeFab"
      >
        <!-- icon + label both inside the same background chip -->
        <span
          class="relative flex flex-col items-center justify-center gap-0.5 px-2 py-1.5 shadow-md"
          style="background-color:var(--color-surface); color:var(--color-ink); border:1px solid var(--color-hairline); border-radius:6px; min-width:52px"
        >
          <span class="text-lg leading-none">{{ item.icon }}</span>
          <span class="text-[9px] font-medium whitespace-nowrap leading-none" style="font-family:var(--font-ui)">{{ item.label }}</span>
          <span
            v-if="item.badge"
            class="absolute -top-1.5 -right-1.5 min-w-4 h-4 px-1 flex items-center justify-center text-[9px] font-bold"
            style="background:var(--color-accent); color:var(--color-paper); border-radius:9999px; font-family:var(--font-mono)"
          >{{ item.badge > 9 ? '9+' : item.badge }}</span>
        </span>
      </RouterLink>

      <!-- + / × trigger -->
      <button
        class="fab-trigger relative z-10 flex items-center justify-center w-10 h-10"
        :class="{ 'is-open': fabOpen }"
        style="background-color:var(--color-accent); color:var(--color-paper); border-radius:var(--radius)"
        @click.stop="toggleFab"
      >
        <svg
          class="w-4 h-4 transition-transform duration-200"
          :class="fabOpen ? 'rotate-45' : ''"
          viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
        >
          <path d="M12 5v14M5 12h14"/>
        </svg>
      </button>
    </div>

    <!-- ── Sacola ──────────────────────────────────────────────────────────── -->
    <RouterLink
      :to="{ name: 'cart' }"
      class="relative flex flex-col items-center gap-0.5 text-xs py-2 px-3"
      :style="route.name === 'cart' ? 'color:var(--color-accent)' : 'color:var(--color-ink-muted)'"
    >
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
        <path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/>
        <line x1="3" y1="6" x2="21" y2="6"/>
        <path d="M16 10a4 4 0 01-8 0"/>
      </svg>
      <span style="font-family:var(--font-ui)">Sacola</span>
      <span
        v-if="cart.totalItems > 0"
        class="absolute top-1.5 right-1.5 w-4 h-4 text-[10px] flex items-center justify-center"
        style="background-color:var(--color-accent); color:var(--color-paper); border-radius:9999px; font-family:var(--font-mono)"
      >{{ cart.totalItems }}</span>
    </RouterLink>

    <!-- ── Perfil ──────────────────────────────────────────────────────────── -->
    <RouterLink
      :to="auth.isAuthenticated ? { name: 'account-orders' } : { name: 'login' }"
      class="flex flex-col items-center gap-0.5 text-xs py-2 px-3"
      :style="route.name?.startsWith('account') ? 'color:var(--color-accent)' : 'color:var(--color-ink-muted)'"
    >
      <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round">
        <circle cx="12" cy="8" r="4"/>
        <path d="M4 20c0-4 3.58-7 8-7s8 3 8 7"/>
      </svg>
      <span style="font-family:var(--font-ui)">Perfil</span>
    </RouterLink>
  </nav>
</template>

<style scoped>
/* Backdrop fade */
.fab-bd-enter-active,
.fab-bd-leave-active { transition: opacity 0.2s ease; }
.fab-bd-enter-from,
.fab-bd-leave-to     { opacity: 0; }

/* FAB button — sits in the bar normally, springs up when opened */
.fab-trigger {
  transform: translateY(0) scale(1);
  box-shadow: none;
  transition:
    transform 0.38s cubic-bezier(0.34, 1.56, 0.64, 1),
    box-shadow 0.3s ease;
}

/* Tap feedback when closed */
.fab-trigger:active {
  transform: translateY(-4px) scale(0.92);
}

/* Floating state when arc is open */
.fab-trigger.is-open {
  transform: translateY(-20px) scale(1.08);
  box-shadow: 0 8px 24px rgba(226, 64, 42, 0.45);
}

/* Tap feedback when already open */
.fab-trigger.is-open:active {
  transform: translateY(-20px) scale(0.94);
}
</style>
