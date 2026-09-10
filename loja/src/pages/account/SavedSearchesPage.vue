<script setup>
import { ref } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import { RouterLink } from 'vue-router'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { useUiStore } from '@/stores/ui'
import { formatRelativeDate } from '@/lib/formatters'
import api from '@/lib/api'

const ui = useUiStore()
const qc = useQueryClient()

const { data: searches, isLoading } = useQuery({
  queryKey: ['saved-searches'],
  queryFn: () => api.get('/saved-searches').then(r => r.data.data).catch(() => []),
})

const deletingId = ref(null)
async function remove(id) {
  deletingId.value = id
  try {
    await api.delete(`/saved-searches/${id}`)
    qc.setQueryData(['saved-searches'], old => old?.filter(s => s.id !== id))
  } catch {
    ui.toastError('Não foi possível remover a busca.')
  } finally {
    deletingId.value = null
  }
}

async function toggleNotify(search) {
  try {
    await api.patch(`/saved-searches/${search.id}`, { notify: !search.notify })
    qc.setQueryData(['saved-searches'], old =>
      old?.map(s => s.id === search.id ? { ...s, notify: !s.notify } : s)
    )
  } catch {
    ui.toastError('Erro ao atualizar alerta.')
  }
}

// Monta a query string para reusar a busca
function toSearchUrl(filters) {
  const params = new URLSearchParams()
  if (!filters) return '/buscar'
  Object.entries(filters).forEach(([k, v]) => { if (v) params.set(k, v) })
  return `/buscar?${params.toString()}`
}
</script>

<template>
  <div class="flex flex-col gap-6 max-w-2xl">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Buscas salvas</h1>
    <p class="text-sm -mt-4" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Receba alertas quando entrar uma peça que combina com suas buscas.
    </p>

    <div v-if="isLoading" class="flex flex-col gap-3">
      <AppSkeleton v-for="i in 3" :key="i" height="64px" />
    </div>

    <div v-else-if="!searches?.length" class="py-12 text-center">
      <p class="font-display text-2xl mb-3" style="color: var(--color-ink)">Nenhuma busca salva</p>
      <p class="text-sm mb-5" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Na página de resultados, clique em "♡ Salvar busca / me avise" para criar alertas automáticos.
      </p>
      <RouterLink to="/buscar" class="text-sm underline" style="color: var(--color-accent)">Ir para busca</RouterLink>
    </div>

    <div v-else class="flex flex-col gap-3">
      <div
        v-for="s in searches"
        :key="s.id"
        class="border p-4 flex items-center gap-4"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <!-- Ícone de alerta -->
        <button
          class="shrink-0 w-8 h-8 flex items-center justify-center border transition-all"
          :style="s.notify
            ? 'border-color: var(--color-verified); color: var(--color-verified); border-radius: var(--radius)'
            : 'border-color: var(--color-hairline); color: var(--color-ink-muted); border-radius: var(--radius)'"
          :title="s.notify ? 'Alerta ativo — clique para desativar' : 'Alerta inativo — clique para ativar'"
          @click="toggleNotify(s)"
        >
          {{ s.notify ? '🔔' : '🔕' }}
        </button>

        <!-- Descrição dos filtros -->
        <div class="flex-1 min-w-0">
          <div class="flex flex-wrap gap-1.5 mb-1">
            <span
              v-for="[key, val] in Object.entries(s.filters ?? {}).filter(([,v]) => v)"
              :key="key"
              class="text-xs border px-1.5 py-0.5"
              style="border-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink); font-family: var(--font-mono)"
            >
              {{ val }}
            </span>
          </div>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Salva {{ formatRelativeDate(s.created_at) }}
          </p>
        </div>

        <!-- Ações -->
        <div class="flex gap-2 shrink-0">
          <RouterLink
            :to="toSearchUrl(s.filters)"
            class="text-xs hover:underline"
            style="color: var(--color-accent); font-family: var(--font-ui)"
          >Ver</RouterLink>
          <button
            class="text-xs hover:underline"
            style="color: var(--color-ink-muted); font-family: var(--font-ui)"
            :disabled="deletingId === s.id"
            @click="remove(s.id)"
          >Remover</button>
        </div>
      </div>
    </div>
  </div>
</template>
