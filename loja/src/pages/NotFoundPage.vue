<script setup>
import { RouterLink } from 'vue-router'
</script>
<template>
  <div class="min-h-screen flex flex-col items-center justify-center px-4 text-center" style="background-color: var(--color-paper)">
    <p class="font-mono text-xs tracking-widest uppercase mb-4" style="color: var(--color-ink-muted)">ERRO 404</p>
    <h1 class="font-display text-6xl mb-4" style="color: var(--color-ink)">Lote não encontrado</h1>
    <p class="text-base mb-8 max-w-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Esta peça pode ter sido vendida ou o endereço está incorreto.
    </p>
    <RouterLink
      to="/"
      class="px-5 py-3 text-sm font-medium hover:shadow-offset transition-all"
      style="background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
    >
      Voltar ao arquivo
    </RouterLink>
  </div>
</template>
