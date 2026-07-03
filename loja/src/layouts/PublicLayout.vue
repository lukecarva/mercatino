<script setup>
import { RouterView } from 'vue-router'
import AppTopBar from '@/components/ui/AppTopBar.vue'
import SiteHeader from '@/components/ui/SiteHeader.vue'
import SiteFooter from '@/components/ui/SiteFooter.vue'
import BottomNav from '@/components/ui/BottomNav.vue'
import ChatPopup from '@/components/chat/ChatPopup.vue'
import SellerChatBubble from '@/components/chat/SellerChatBubble.vue'
</script>

<template>
  <div class="min-h-screen flex flex-col" style="background-color: var(--color-paper)">
    <AppTopBar />
    <SiteHeader />
    <main class="flex-1">
      <RouterView />
    </main>
    <SiteFooter class="hidden md:block" />
    <BottomNav class="md:hidden" />
    <ChatPopup />
    <SellerChatBubble />
  </div>
</template>
