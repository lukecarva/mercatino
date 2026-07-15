<script setup>
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import { formatCurrency, formatLotCode } from '@/lib/formatters'
import api from '@/lib/api'

const props = defineProps({
  product:          { type: Object,  required: true },
  initialFavorited: { type: Boolean, default: false },
})

const emit = defineEmits(['favorited'])

const hovered    = ref(false)
const favorited  = ref(props.initialFavorited)
const favoriting = ref(false)

const CONDITION_SHORT = {
  new_tag:   'Novo c/ etiqueta',
  new:       'Novo',
  like_new:  'Seminovo',
  very_good: 'Muito bom',
  good:      'Bom estado',
  fair:      'Usado',
}

async function toggleFavorite(e) {
  e.preventDefault()
  e.stopPropagation()
  if (favoriting.value) return
  favoriting.value = true
  try {
    await api.post(`/favorites/${props.product.id}`)
    favorited.value = !favorited.value
    emit('favorited', props.product.id)
  } catch { /* silently fail */ }
  favoriting.value = false
}
</script>

<template>
  <RouterLink
    :to="{ name: 'product', params: { slug: product.slug } }"
    class="product-card"
    @mouseenter="hovered = true"
    @mouseleave="hovered = false"
  >
    <!-- ── Imagem 3:4 ── -->
    <div
      class="product-card__image"
      :style="hovered ? 'box-shadow: var(--shadow-offset)' : ''"
    >
      <!-- Foto principal / crossfade -->
      <img
        v-if="product.cover_image"
        :src="product.cover_image"
        :alt="product.title"
        loading="lazy"
        decoding="async"
        :style="hovered && product.second_image ? 'opacity:0' : 'opacity:1'"
        style="transition: opacity 250ms ease"
      />
      <img
        v-if="product.second_image"
        :src="product.second_image"
        :alt="product.title"
        loading="lazy"
        decoding="async"
        class="absolute inset-0 w-full h-full object-cover"
        :style="hovered ? 'opacity:1' : 'opacity:0'"
        style="transition: opacity 250ms ease"
        aria-hidden="true"
      />

      <!-- Fallback sem foto -->
      <div
        v-if="!product.cover_image"
        class="absolute inset-0 flex items-center justify-center"
      >
        <span class="text-meta text-ink-muted">SEM FOTO</span>
      </div>

      <!-- Favoritar -->
      <button
        class="absolute top-2 right-2 flex items-center justify-center transition-opacity"
        style="
          width: 32px; height: 32px;
          background: var(--color-paper);
          border: 1px solid var(--color-hairline);
          border-radius: var(--radius);
          opacity: 0.9;
          font-size: 16px;
          line-height: 1;
          color: var(--color-ink);
        "
        :aria-label="(favorited ? 'Remover dos favoritos: ' : 'Favoritar: ') + product.title"
        @click.stop.prevent="toggleFavorite($event)"
      >
        {{ favorited ? '♥' : '♡' }}
      </button>

      <!-- Autenticado — badge no canto inferior esquerdo -->
      <div
        v-if="product.authenticity_status === 'verified'"
        class="absolute bottom-0 left-0 right-0 flex items-center gap-1.5 px-2 py-1.5"
        style="background: linear-gradient(to top, rgba(22,19,15,0.7) 0%, transparent 100%)"
      >
        <span
          class="badge badge--verified"
          style="font-size: 9px; padding: 2px 6px"
        >✓ AUTENTICADO</span>
      </div>
    </div>

    <!-- ── Metadados do lote ── -->
    <div class="product-card__meta">
      <!-- Marca -->
      <p class="product-card__brand">{{ product.brand?.name ?? '—' }}</p>

      <!-- Título -->
      <p class="product-card__title">{{ product.title }}</p>

      <!-- Condição + tamanho em mono -->
      <p v-if="product.condition" class="product-card__condition">
        {{ CONDITION_SHORT[product.condition] ?? product.condition }}
        <span v-if="product.size"> · {{ product.size }}</span>
      </p>

      <!-- Preço -->
      <p class="product-card__price">{{ formatCurrency(product.price) }}</p>

      <!-- Código de lote + vendedor verificado -->
      <div class="flex items-center justify-between mt-1">
        <p class="product-card__lot">{{ formatLotCode(product.id) }}</p>
        <p
          v-if="product.seller?.is_verified"
          class="text-meta"
          style="color: var(--color-verified)"
        >✓ verif.</p>
      </div>
    </div>
  </RouterLink>
</template>
