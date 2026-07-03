<script setup>
import { RouterView, RouterLink } from 'vue-router'
</script>

<template>
  <div class="min-h-screen flex flex-col" style="background-color: var(--color-paper)">
    <!-- Header minimalista -->
    <header class="hairline-b px-6 py-4 flex items-center justify-between" style="background-color: var(--color-surface)">
      <RouterLink to="/" class="font-display text-xl" style="color: var(--color-ink)">
        Mercatino
      </RouterLink>
      <span class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Compra segura
      </span>
    </header>
    <main class="flex-1 max-w-[1440px] mx-auto w-full px-4 md:px-8 py-8">
      <RouterView />
    </main>
  </div>
</template>
