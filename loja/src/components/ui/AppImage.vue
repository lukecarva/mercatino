<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  src:     { type: String, default: null },
  alt:     { type: String, default: '' },
  aspect:  { type: String, default: '3/4' },   // CSS aspect-ratio
  lqip:    { type: String, default: null },     // Low Quality Image Placeholder URL
  sizes:   { type: String, default: null },     // srcset sizes string
  srcset:  { type: String, default: null },     // srcset value
  cover:   { type: Boolean, default: true },    // object-fit: cover vs contain
  eager:   { type: Boolean, default: false },   // loading="eager" para LCP images
})

const loaded  = ref(false)
const errored = ref(false)

function onLoad()  { loaded.value  = true }
function onError() { errored.value = true }
</script>

<template>
  <div
    class="relative overflow-hidden"
    :style="`aspect-ratio: ${aspect}; background-color: var(--color-hairline)`"
  >
    <!-- LQIP blur placeholder -->
    <img
      v-if="lqip && !loaded"
      :src="lqip"
      :alt="alt"
      aria-hidden="true"
      class="absolute inset-0 w-full h-full blur-sm scale-105 transition-opacity"
      :class="loaded ? 'opacity-0' : 'opacity-100'"
      :style="cover ? 'object-fit: cover' : 'object-fit: contain'"
    />

    <!-- Imagem principal -->
    <img
      v-if="src && !errored"
      :src="src"
      :alt="alt"
      :srcset="srcset"
      :sizes="sizes"
      :loading="eager ? 'eager' : 'lazy'"
      :decoding="eager ? 'sync' : 'async'"
      class="absolute inset-0 w-full h-full transition-opacity duration-300"
      :class="loaded ? 'opacity-100' : 'opacity-0'"
      :style="cover ? 'object-fit: cover' : 'object-fit: contain'"
      @load="onLoad"
      @error="onError"
    />

    <!-- Fallback sem imagem -->
    <div
      v-if="!src || errored"
      class="absolute inset-0 flex items-center justify-center"
    >
      <span class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">
        SEM FOTO
      </span>
    </div>

    <!-- Slot para overlays (selo, favoritar, etc.) -->
    <slot />
  </div>
</template>
