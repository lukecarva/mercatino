<script setup>
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import ProductCard from '@/components/product/ProductCard.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { RouterLink } from 'vue-router'
import api from '@/lib/api'

const qc = useQueryClient()

const { data: favorites, isLoading } = useQuery({
  queryKey: ['favorites'],
  queryFn: () => api.get('/favorites').then(r => r.data.data).catch(() => []),
})

function onFavorited(productId) {
  // Remove otimistamente da lista ao desfavoritar
  qc.setQueryData(['favorites'], (old) =>
    old?.filter(p => p.id !== productId) ?? old
  )
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <div class="flex items-center justify-between">
      <h1 class="font-display text-3xl" style="color: var(--color-ink)">Favoritos</h1>
      <p v-if="favorites?.length" class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
        {{ favorites.length }} peça{{ favorites.length !== 1 ? 's' : '' }}
      </p>
    </div>

    <div v-if="isLoading" class="grid grid-cols-2 md:grid-cols-4 gap-5">
      <div v-for="i in 8" :key="i" class="flex flex-col gap-2">
        <AppSkeleton height="240px" />
        <AppSkeleton height="12px" width="60%" />
        <AppSkeleton height="16px" width="40%" />
      </div>
    </div>

    <div v-else-if="!favorites?.length" class="py-16 text-center">
      <p class="font-display text-2xl mb-4" style="color: var(--color-ink)">Nenhum favorito ainda</p>
      <p class="text-sm mb-6" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Toque em ♡ em qualquer peça para salvar aqui.
      </p>
      <RouterLink to="/buscar" class="text-sm underline" style="color: var(--color-accent)">
        Explorar o arquivo
      </RouterLink>
    </div>

    <div v-else class="grid grid-cols-2 md:grid-cols-4 gap-5">
      <ProductCard
        v-for="product in favorites"
        :key="product.id"
        :product="product"
        :initial-favorited="true"
        @favorited="onFavorited"
      />
    </div>
  </div>
</template>
