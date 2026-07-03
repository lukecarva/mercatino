<script setup>
import { ref, onMounted, onUnmounted } from 'vue'
import api from '@/lib/api'

const messages = ref([])
const current  = ref(0)
let timer = null

onMounted(async () => {
  try {
    const { data } = await api.get('/topbar-messages')
    messages.value = data ?? []
    if (messages.value.length > 1) {
      timer = setInterval(() => {
        current.value = (current.value + 1) % messages.value.length
      }, 4000)
    }
  } catch { /* silencioso — topbar é opcional */ }
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
})
</script>

<template>
  <div
    v-if="messages.length"
    style="background: #111; color: #fff; text-align: center; padding: 8px 16px; font-size: 13px; font-family: var(--font-ui); font-weight: 500; min-height: 36px; display: flex; align-items: center; justify-content: center; overflow: hidden; position: relative;"
  >
    <Transition name="topbar-slide" mode="out-in">
      <span :key="current" style="display: block">{{ messages[current] }}</span>
    </Transition>
  </div>
</template>

<style scoped>
.topbar-slide-enter-active,
.topbar-slide-leave-active {
  transition: opacity 0.35s ease, transform 0.35s ease;
}
.topbar-slide-enter-from {
  opacity: 0;
  transform: translateY(6px);
}
.topbar-slide-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}
</style>
