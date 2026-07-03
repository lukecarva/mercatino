<script setup>
import { useUiStore } from '@/stores/ui'
import { onMounted, onUnmounted } from 'vue'

const ui = useUiStore()

function onToastEvent(e) {
  ui.toast(e.detail.message, e.detail.type)
}

onMounted(() => window.addEventListener('toast', onToastEvent))
onUnmounted(() => window.removeEventListener('toast', onToastEvent))
</script>

<template>
  <Teleport to="body">
    <div class="fixed bottom-4 right-4 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none">
      <TransitionGroup name="toast">
        <div
          v-for="t in ui.toasts"
          :key="t.id"
          class="pointer-events-auto px-4 py-3 text-sm shadow-offset flex items-center justify-between gap-3"
          :style="`
            border-radius: var(--radius);
            font-family: var(--font-ui);
            ${t.type === 'error' ? 'background: var(--color-accent); color: var(--color-paper)' : ''}
            ${t.type === 'success' ? 'background: var(--color-verified); color: var(--color-paper)' : ''}
            ${t.type === 'info' ? 'background: var(--color-ink); color: var(--color-paper)' : ''}
          `"
        >
          <span>{{ t.message }}</span>
          <button class="opacity-70 hover:opacity-100 transition-opacity" @click="ui.dismissToast(t.id)">×</button>
        </div>
      </TransitionGroup>
    </div>
  </Teleport>
</template>

<style scoped>
.toast-enter-active, .toast-leave-active { transition: all 200ms ease; }
.toast-enter-from { opacity: 0; transform: translateY(8px); }
.toast-leave-to  { opacity: 0; transform: translateX(16px); }
</style>
