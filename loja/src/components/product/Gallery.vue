<script setup>
import { ref, computed, watch, nextTick } from 'vue'

const props = defineProps({
  images: { type: Array, default: () => [] },
  title:  { type: String, default: '' },
})

const activeIndex  = ref(0)
const zoomed       = ref(false)
const zoomPos      = ref({ x: 50, y: 50 })
const touchStartX  = ref(0)
const touchStartY  = ref(0)
const thumbsEl     = ref(null)

const activeImage = computed(() => props.images[activeIndex.value])

// ── Desktop zoom ──
function onMouseMove(e) {
  if (!zoomed.value) return
  const rect = e.currentTarget.getBoundingClientRect()
  zoomPos.value = {
    x: ((e.clientX - rect.left)  / rect.width)  * 100,
    y: ((e.clientY - rect.top)   / rect.height) * 100,
  }
}

// ── Mobile swipe ──
function onTouchStart(e) {
  touchStartX.value = e.touches[0].clientX
  touchStartY.value = e.touches[0].clientY
}

function onTouchEnd(e) {
  const dx = e.changedTouches[0].clientX - touchStartX.value
  const dy = e.changedTouches[0].clientY - touchStartY.value
  // Only act when swipe is more horizontal than vertical
  if (Math.abs(dx) < Math.abs(dy) || Math.abs(dx) < 40) return
  if (dx < 0 && activeIndex.value < props.images.length - 1) activeIndex.value++
  else if (dx > 0 && activeIndex.value > 0) activeIndex.value--
}

// ── Keyboard / arrow nav ──
function prev() { if (activeIndex.value > 0) activeIndex.value-- }
function next() { if (activeIndex.value < props.images.length - 1) activeIndex.value++ }

// ── Scroll active thumbnail into view ──
watch(activeIndex, (i) => {
  nextTick(() => {
    const strip = thumbsEl.value
    if (!strip) return
    const btn = strip.children[i]
    if (btn) btn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' })
  })
})
</script>

<template>
  <div class="flex flex-col gap-3">

    <!-- ── Main image ── -->
    <div
      class="relative w-full overflow-hidden"
      style="aspect-ratio: 3/4; background-color: var(--color-hairline); border-radius: var(--radius)"
      :class="zoomed ? 'cursor-zoom-out' : 'cursor-zoom-in'"
      @click="zoomed = !zoomed"
      @mouseleave="zoomed = false; zoomPos = { x: 50, y: 50 }"
      @mousemove="onMouseMove"
      @touchstart.passive="onTouchStart"
      @touchend.passive="onTouchEnd"
    >
      <template v-if="activeImage">
        <img
          :src="activeImage.url"
          :alt="activeImage.alt ?? title"
          class="w-full h-full object-cover transition-transform duration-200 select-none"
          draggable="false"
          :style="zoomed
            ? `transform: scale(2); transform-origin: ${zoomPos.x}% ${zoomPos.y}%; cursor: zoom-out`
            : 'transform: scale(1)'"
        />
      </template>
      <div v-else class="w-full h-full flex items-center justify-center">
        <span class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">SEM FOTO</span>
      </div>

      <!-- Prev / Next arrows (desktop) -->
      <template v-if="images.length > 1">
        <button
          v-show="activeIndex > 0"
          class="hidden md:flex absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 items-center justify-center transition-opacity"
          style="background: white; border: 1px solid var(--color-hairline); border-radius: var(--radius)"
          @click.stop="prev"
          aria-label="Foto anterior"
        >
          <svg width="6" height="10" viewBox="0 0 6 10" fill="none" stroke="currentColor"
               stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="5 1 1 5 5 9"/>
          </svg>
        </button>
        <button
          v-show="activeIndex < images.length - 1"
          class="hidden md:flex absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 items-center justify-center transition-opacity"
          style="background: white; border: 1px solid var(--color-hairline); border-radius: var(--radius)"
          @click.stop="next"
          aria-label="Próxima foto"
        >
          <svg width="6" height="10" viewBox="0 0 6 10" fill="none" stroke="currentColor"
               stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="1 1 5 5 1 9"/>
          </svg>
        </button>
      </template>

      <!-- Dots (mobile only — position feedback during swipe) -->
      <div v-if="images.length > 1" class="md:hidden absolute inset-x-0 bottom-3 flex justify-center gap-1.5 pointer-events-none">
        <span
          v-for="(_, i) in images"
          :key="i"
          class="rounded-full transition-all"
          :style="activeIndex === i
            ? 'width:8px; height:8px; background:white; box-shadow:0 0 0 1px rgba(0,0,0,0.25)'
            : 'width:6px; height:6px; background:rgba(255,255,255,0.5); margin-top:1px'"
        />
      </div>
    </div>

    <!-- ── Thumbnail strip (all sizes) ── -->
    <div
      v-if="images.length > 1"
      ref="thumbsEl"
      class="flex gap-2 overflow-x-auto"
      style="scrollbar-width: none; -webkit-overflow-scrolling: touch; padding-bottom: 2px"
    >
      <button
        v-for="(img, i) in images"
        :key="i"
        class="flex-none overflow-hidden border-2 transition-all"
        :style="{
          width: '64px',
          height: '64px',
          borderRadius: 'var(--radius)',
          borderColor: activeIndex === i ? 'var(--color-ink)' : 'transparent',
          opacity: activeIndex === i ? 1 : 0.5,
        }"
        :aria-label="`Ver foto ${i + 1}`"
        :aria-current="activeIndex === i ? 'true' : undefined"
        @click="activeIndex = i"
      >
        <img
          :src="img.url"
          :alt="img.alt ?? title"
          class="w-full h-full object-cover"
          loading="lazy"
          draggable="false"
        />
      </button>
    </div>

  </div>
</template>
