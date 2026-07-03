<script setup>
import { watch } from 'vue'
import { RouterView } from 'vue-router'
import ToastContainer from '@/components/ui/ToastContainer.vue'
import { useAuthStore } from '@/stores/auth'
import { useChatStore } from '@/stores/chat'

const auth      = useAuthStore()
const chatStore = useChatStore()

watch(() => auth.isAuthenticated, (authenticated) => {
  if (authenticated) chatStore.fetchConversations()
  else chatStore.reset()
}, { immediate: true })
</script>

<template>
  <RouterView />
  <ToastContainer />
</template>
