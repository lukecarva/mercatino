<script setup>
import { useNotificationsStore } from '@/stores/notifications'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { formatRelativeDate } from '@/lib/formatters'
import { onMounted, ref } from 'vue'

const notifications = useNotificationsStore()
const loading = ref(true)

onMounted(async () => {
  try {
    await notifications.fetchNotifications()
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="flex flex-col gap-6 max-w-2xl">
    <div class="flex items-center justify-between">
      <h1 class="font-display text-3xl" style="color: var(--color-ink)">Notificações</h1>
      <AppButton
        v-if="notifications.unreadCount > 0"
        variant="ghost"
        size="sm"
        @click="notifications.markAllRead()"
      >
        Marcar todas como lidas
      </AppButton>
    </div>

    <div v-if="loading" class="flex flex-col gap-2">
      <AppSkeleton v-for="i in 5" :key="i" height="64px" />
    </div>

    <div v-else-if="!notifications.list.length" class="py-12 text-center">
      <p class="font-display text-2xl" style="color: var(--color-ink)">Tudo em dia</p>
      <p class="text-sm mt-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Nenhuma notificação no momento.</p>
    </div>

    <div v-else class="flex flex-col gap-1">
      <div
        v-for="n in notifications.list"
        :key="n.id"
        class="flex items-start gap-3 px-4 py-3 border cursor-pointer transition-colors"
        :style="!n.read_at
          ? 'border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)'
          : 'border-color: transparent; border-radius: var(--radius)'"
        @click="!n.read_at && notifications.markRead(n.id)"
      >
        <!-- Dot não lido -->
        <span
          class="mt-1.5 w-2 h-2 rounded-full shrink-0"
          :style="!n.read_at ? 'background-color: var(--color-accent)' : 'background-color: transparent'"
        />
        <div class="flex-1 min-w-0">
          <p class="text-sm leading-snug" style="color: var(--color-ink); font-family: var(--font-ui)">
            {{ n.data?.message ?? n.type?.split('\\').pop() }}
          </p>
          <p class="text-xs mt-0.5" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
            {{ formatRelativeDate(n.created_at) }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
