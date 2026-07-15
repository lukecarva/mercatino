<script setup>
import { ref } from 'vue'
import FilterRail from './FilterRail.vue'
import AppButton from '@/components/ui/AppButton.vue'

const props = defineProps({
  facets: { type: Object, default: () => ({}) },
  totalResults: { type: Number, default: 0 },
})

const open = ref(false)
</script>

<template>
  <!-- Botão que abre o sheet -->
  <button
    class="flex items-center gap-2 text-sm border px-4 py-2.5"
    style="border-color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink)"
    @click="open = true"
  >
    ⊟ Filtrar
    <span v-if="totalResults" class="text-xs" style="color: var(--color-ink-muted)">
      {{ totalResults.toLocaleString('pt-BR') }} resultado{{ totalResults !== 1 ? 's' : '' }}
    </span>
  </button>

  <!-- Overlay + Sheet -->
  <Teleport to="body">
    <Transition name="sheet">
      <div v-if="open" class="fixed inset-0 z-50 flex flex-col justify-end">
        <!-- Backdrop -->
        <div
          class="absolute inset-0"
          style="background: rgba(22,19,15,0.5)"
          @click="open = false"
        />

        <!-- Sheet -->
        <div
          class="relative z-10 overflow-y-auto px-4 pt-6 pb-8"
          style="background-color: var(--color-surface); border-radius: var(--radius) var(--radius) 0 0; max-height: 85dvh"
        >
          <!-- Handle -->
          <div class="w-10 h-1 mx-auto mb-6" style="background-color: var(--color-hairline); border-radius: 9999px" />

          <div class="flex items-center justify-between mb-6">
            <h2 class="font-display text-xl" style="color: var(--color-ink)">Filtros</h2>
            <button
              class="text-sm hover:underline"
              style="color: var(--color-ink-muted); font-family: var(--font-ui)"
              @click="open = false"
            >
              ✕ Fechar
            </button>
          </div>

          <FilterRail :facets="facets" />

          <!-- CTA fixo no fundo -->
          <div class="sticky bottom-0 pt-4 pb-2" style="background-color: var(--color-surface)">
            <AppButton variant="primary" size="lg" class="w-full" @click="open = false">
              Ver {{ totalResults.toLocaleString('pt-BR') }} resultado{{ totalResults !== 1 ? 's' : '' }}
            </AppButton>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.sheet-enter-active, .sheet-leave-active { transition: all 250ms ease; }
.sheet-enter-from, .sheet-leave-to { opacity: 0; }
.sheet-enter-from > div:last-child, .sheet-leave-to > div:last-child { transform: translateY(100%); }
</style>
