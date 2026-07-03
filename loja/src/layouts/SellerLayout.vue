<script setup>
import { RouterView, RouterLink, useRoute, useRouter } from 'vue-router'
import SiteHeader from '@/components/ui/SiteHeader.vue'
import PlanBadge from '@/components/seller/PlanBadge.vue'
import { usePlanStore } from '@/stores/plan'
import { useAuthStore } from '@/stores/auth'
import SellerChatBubble from '@/components/chat/SellerChatBubble.vue'

const route = useRoute()
const router = useRouter()
const planStore = usePlanStore()
const auth = useAuthStore()

const navLinks = [
  { name: 'seller-dashboard', label: 'Dashboard' },
  { name: 'seller-listings',  label: 'Meus anúncios' },
  { name: 'seller-orders',    label: 'Pedidos' },
  { name: 'seller-finances',  label: 'Financeiro' },
  { name: 'seller-reviews',   label: 'Avaliações' },
  { name: 'seller-plan',      label: 'Meu plano' },
  { name: 'seller-profile',   label: 'Personalizar perfil' },
]

async function logout() {
  await auth.logout()
  router.push({ name: 'home' })
}
</script>

<template>
  <div class="min-h-screen flex flex-col" style="background-color: var(--color-paper)">
    <SiteHeader />

    <!-- ── Mobile tab strip (md:hidden) ───────────────────────────────── -->
    <div class="md:hidden overflow-x-auto hairline-b" style="background-color: var(--color-surface)">
      <div class="flex whitespace-nowrap px-3">
        <RouterLink
          v-for="link in navLinks"
          :key="link.name"
          :to="{ name: link.name }"
          class="shrink-0 px-3 py-3 text-sm border-b-2 transition-colors"
          :style="[
            { fontFamily: 'var(--font-ui)' },
            route.name === link.name
              ? { borderColor: 'var(--color-accent)', color: 'var(--color-accent)', fontWeight: '600' }
              : { borderColor: 'transparent', color: 'var(--color-ink-muted)' },
          ]"
        >{{ link.label }}</RouterLink>

        <RouterLink
          :to="{ name: 'account-orders' }"
          class="shrink-0 px-3 py-3 text-sm border-b-2 transition-colors"
          :style="{ borderColor: 'transparent', color: 'var(--color-ink-muted)', fontFamily: 'var(--font-ui)' }"
        >Minha conta →</RouterLink>
      </div>
    </div>

    <div class="max-w-[1440px] mx-auto w-full px-4 md:px-8 py-8 flex gap-8">
      <!-- Sidebar -->
      <nav class="hidden md:flex flex-col w-56 shrink-0 gap-1">
        <!-- Loja + plano -->
        <div class="mb-3 px-3 pb-3 hairline-b">
          <p class="text-sm font-semibold mb-2" style="color: var(--color-ink); font-family: var(--font-ui)">
            {{ auth.user?.seller_profile?.store_name ?? auth.user?.name }}
          </p>
          <PlanBadge :slug="planStore.currentPlanSlug" />
        </div>

        <RouterLink
          v-for="link in navLinks"
          :key="link.name"
          :to="{ name: link.name }"
          class="px-3 py-2 text-sm transition-colors"
          :class="route.name === link.name ? 'font-semibold' : 'hover:text-ink'"
          style="font-family: var(--font-ui); color: var(--color-ink)"
        >
          {{ link.label }}
        </RouterLink>

        <!-- Link conta do comprador -->
        <RouterLink
          :to="{ name: 'account-orders' }"
          class="px-3 py-2 text-sm transition-colors"
          style="font-family: var(--font-ui); color: var(--color-ink-muted)"
        >
          Minha conta →
        </RouterLink>

        <!-- Sair -->
        <button
          class="mt-4 px-3 py-2 text-sm text-left hairline-t pt-4 transition-colors hover:underline"
          style="font-family: var(--font-ui); color: var(--color-ink-muted)"
          @click="logout"
        >
          Sair
        </button>
      </nav>

      <!-- Conteúdo -->
      <main class="flex-1 min-w-0">
        <RouterView />
      </main>
    </div>
    <SellerChatBubble />
  </div>
</template>
