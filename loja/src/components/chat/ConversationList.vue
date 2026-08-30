<script setup>
import { formatRelativeDate } from '@/lib/formatters'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'

defineProps({
  conversations: { type: Array, default: () => [] },
  activeId:      { type: Number, default: null },
  loading:       Boolean,
})

defineEmits(['select'])
</script>

<template>
  <div class="flex flex-col h-full">
    <div class="px-4 py-3 hairline-b">
      <h2 class="font-display text-lg" style="color: var(--color-ink)">Mensagens</h2>
    </div>

    <div class="flex-1 overflow-y-auto">
      <!-- Loading -->
      <div v-if="loading" class="flex flex-col gap-2 p-3">
        <AppSkeleton v-for="i in 5" :key="i" height="64px" />
      </div>

      <!-- Vazio -->
      <div v-else-if="!conversations.length" class="p-6 text-center">
        <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Nenhuma conversa ainda.</p>
      </div>

      <!-- Lista -->
      <button
        v-else
        v-for="conv in conversations"
        :key="conv.id"
        class="w-full text-left flex items-center gap-3 px-4 py-3 hairline-b transition-colors"
        :style="activeId === conv.id
          ? 'background-color: var(--color-surface)'
          : 'background-color: transparent'"
        @click="$emit('select', conv)"
      >
        <!-- Avatar -->
        <div
          class="w-10 h-10 shrink-0 flex items-center justify-center text-sm font-bold"
          style="background-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-display)"
        >
          {{ conv.other_party?.name?.[0] ?? '?' }}
        </div>

        <div class="flex-1 min-w-0">
          <div class="flex items-baseline justify-between gap-2">
            <p
              class="text-sm font-medium truncate"
              :style="conv.unread_count ? 'color: var(--color-ink); font-weight: 600' : 'color: var(--color-ink)'"
              style="font-family: var(--font-ui)"
            >
              {{ conv.other_party?.name ?? conv.other_party?.store_name }}
            </p>
            <p class="text-xs shrink-0" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ formatRelativeDate(conv.last_message_at) }}
            </p>
          </div>

          <div class="flex items-center gap-2">
            <!-- Produto referenciado -->
            <p v-if="conv.product?.title" class="text-xs truncate" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
              {{ conv.product.title }}
            </p>
            <!-- Badge não lido -->
            <span
              v-if="conv.unread_count"
              class="shrink-0 w-4 h-4 text-xs flex items-center justify-center"
              style="background-color: var(--color-accent); color: var(--color-paper); border-radius: 9999px; font-family: var(--font-mono)"
            >
              {{ conv.unread_count > 9 ? '9+' : conv.unread_count }}
            </span>
          </div>
        </div>
      </button>
    </div>
  </div>
</template>
