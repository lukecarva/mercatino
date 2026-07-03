<script setup>
import { RouterLink } from 'vue-router'
</script>

<template>
  <footer class="hairline-t mt-16 py-12 px-8" style="background-color: var(--color-surface)">
    <div class="max-w-[1440px] mx-auto grid grid-cols-4 gap-8">
      <div>
        <p class="font-display text-xl mb-2" style="color: var(--color-ink)">Mercatino</p>
        <p class="text-xs leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          Peças originais, autenticadas e certificadas. Moda de marca com procedência.
        </p>
      </div>

      <div>
        <p class="text-xs font-semibold tracking-wider uppercase mb-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Comprar</p>
        <ul class="flex flex-col gap-2 text-sm" style="font-family: var(--font-ui)">
          <li><RouterLink to="/buscar" class="hover:underline" style="color: var(--color-ink)">Todos os produtos</RouterLink></li>
          <li><RouterLink to="/buscar?autenticado=true" class="hover:underline" style="color: var(--color-ink)">Autenticados</RouterLink></li>
          <li><RouterLink to="/buscar?sort=newest" class="hover:underline" style="color: var(--color-ink)">Recém-chegados</RouterLink></li>
        </ul>
      </div>

      <div>
        <p class="text-xs font-semibold tracking-wider uppercase mb-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Vender</p>
        <ul class="flex flex-col gap-2 text-sm" style="font-family: var(--font-ui)">
          <li><RouterLink :to="{ name: 'plans' }" class="hover:underline" style="color: var(--color-ink)">Planos</RouterLink></li>
          <li><RouterLink :to="{ name: 'seller-dashboard' }" class="hover:underline" style="color: var(--color-ink)">Painel do vendedor</RouterLink></li>
        </ul>
      </div>

      <div>
        <p class="text-xs font-semibold tracking-wider uppercase mb-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Confiança</p>
        <ul class="flex flex-col gap-2 text-sm" style="font-family: var(--font-ui)">
          <li><RouterLink :to="{ name: 'authentication' }" class="hover:underline" style="color: var(--color-ink)">Como autenticamos</RouterLink></li>
          <li><RouterLink :to="{ name: 'buyer-protection' }" class="hover:underline" style="color: var(--color-ink)">Proteção ao comprador</RouterLink></li>
        </ul>
      </div>
    </div>
    <div class="max-w-[1440px] mx-auto mt-8 hairline-t pt-6 flex justify-between items-center">
      <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">© 2025 Mercatino</p>
      <div class="flex gap-4 text-xs" style="font-family: var(--font-ui); color: var(--color-ink-muted)">
        <a href="#" class="hover:underline">Termos</a>
        <a href="#" class="hover:underline">Privacidade (LGPD)</a>
      </div>
    </div>
  </footer>
</template>
