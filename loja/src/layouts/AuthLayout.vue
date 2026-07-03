<script setup>
import { RouterView } from 'vue-router'
import { RouterLink } from 'vue-router'
</script>

<template>
  <div class="min-h-screen flex flex-col items-center justify-center px-4" style="background-color: var(--color-paper)">
    <RouterLink to="/" class="mb-10 block">
      <span class="font-display text-3xl tracking-tight" style="color: var(--color-ink)">Mercatino</span>
    </RouterLink>
    <div class="w-full max-w-md">
      <RouterView />
    </div>
  </div>
</template>
