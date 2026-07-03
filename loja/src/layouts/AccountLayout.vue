<script setup>
import { RouterView, RouterLink, useRoute, useRouter } from 'vue-router'
import SiteHeader from '@/components/ui/SiteHeader.vue'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const navLinks = [
  { name: 'account-orders',         label: 'Pedidos' },
  { name: 'account-favorites',      label: 'Favoritos' },
  { name: 'account-addresses',      label: 'Endereços' },
  { name: 'account-saved-searches', label: 'Buscas salvas' },
  { name: 'account-coupons',        label: 'Cupons' },
  { name: 'account-notifications',  label: 'Notificações' },
  { name: 'account-profile',        label: 'Perfil' },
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

        <!-- Seller / buyer CTA -->
        <RouterLink
          v-if="auth.isSeller"
          :to="{ name: 'seller-dashboard' }"
          class="shrink-0 px-3 py-3 text-sm font-semibold border-b-2 transition-colors"
          :style="{ borderColor: 'transparent', color: 'var(--color-verified)', fontFamily: 'var(--font-ui)' }"
        >Painel →</RouterLink>
        <RouterLink
          v-else
          :to="{ name: 'become-seller' }"
          class="shrink-0 px-3 py-3 text-sm border-b-2 transition-colors"
          :style="{ borderColor: 'transparent', color: 'var(--color-accent)', fontFamily: 'var(--font-ui)' }"
        >Vender →</RouterLink>
      </div>
    </div>

    <div class="max-w-[1440px] mx-auto w-full px-4 md:px-8 py-8 flex gap-8">
      <!-- Sidebar -->
      <nav class="hidden md:flex flex-col w-52 shrink-0 gap-1">
        <!-- Nome do usuário -->
        <p class="px-3 pb-3 text-sm font-semibold hairline-b mb-2" style="color: var(--color-ink); font-family: var(--font-ui)">
          {{ auth.user?.name ?? 'Minha conta' }}
        </p>

        <RouterLink
          v-for="link in navLinks"
          :key="link.name"
          :to="{ name: link.name }"
          class="px-3 py-2 text-sm transition-colors rounded"
          :class="route.name === link.name ? 'font-semibold' : 'hover:text-ink'"
          style="font-family: var(--font-ui); color: var(--color-ink)"
        >
          {{ link.label }}
        </RouterLink>

        <!-- Separador vendedor -->
        <div class="my-1" style="border-top: 1px solid var(--color-hairline)"></div>

        <!-- Já é vendedor: link para o painel -->
        <RouterLink
          v-if="auth.isSeller"
          :to="{ name: 'seller-dashboard' }"
          class="px-3 py-2 text-sm font-semibold transition-colors"
          style="font-family: var(--font-ui); color: var(--color-verified)"
        >
          Painel do vendedor →
        </RouterLink>

        <!-- Ainda não é vendedor: CTA para se cadastrar -->
        <RouterLink
          v-else
          :to="{ name: 'become-seller' }"
          class="px-3 py-2 text-sm transition-colors"
          style="font-family: var(--font-ui); color: var(--color-accent)"
        >
          Quero vender aqui →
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
  </div>
</template>
