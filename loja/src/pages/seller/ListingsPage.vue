<script setup>
import { ref, computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppBadge from '@/components/ui/AppBadge.vue'
import PlanUpgradePrompt from '@/components/seller/PlanUpgradePrompt.vue'
import { usePlanStore } from '@/stores/plan'
import { useUiStore } from '@/stores/ui'
import { formatCurrency, formatLotCode } from '@/lib/formatters'
import api from '@/lib/api'
const plan = usePlanStore()
const ui = useUiStore()
const qc = useQueryClient()

const selected = ref(new Set())
const statusFilter = ref('all')

const { data, isLoading } = useQuery({
  queryKey: computed(() => ['seller-listings', statusFilter.value]),
  queryFn: () => api.get('/seller/products', {
    params: statusFilter.value !== 'all' ? { status: statusFilter.value } : {},
  }).then(r => r.data.data ?? r.data ?? []).catch(() => []),
})

const STATUS_FILTERS = [
  { value: 'all',            label: 'Todos' },
  { value: 'active',         label: 'Ativos' },
  { value: 'paused',         label: 'Pausados' },
  { value: 'pending_review', label: 'Em análise' },
  { value: 'sold',           label: 'Vendidos' },
]

const STATUS_BADGE = {
  active:         { variant: 'verified', label: 'ATIVO' },
  paused:         { variant: 'muted',    label: 'PAUSADO' },
  pending_review: { variant: 'default',  label: 'EM ANÁLISE' },
  sold:           { variant: 'accent',   label: 'VENDIDO' },
  draft:          { variant: 'muted',    label: 'RASCUNHO' },
  rejected:       { variant: 'accent',   label: 'REPROVADO' },
  suspended:      { variant: 'accent',   label: 'SUSPENSO' },
}

function toggleSelect(id) {
  if (selected.value.has(id)) selected.value.delete(id)
  else selected.value.add(id)
}

const allSelected = computed(() =>
  data.value?.length > 0 && selected.value.size === data.value.length,
)
function toggleAll() {
  if (allSelected.value) selected.value.clear()
  else data.value?.forEach(p => selected.value.add(p.id))
}

// Ações em massa
const bulkLoading = ref(false)
async function bulkAction(action) {
  if (!selected.value.size) return
  bulkLoading.value = true
  const count  = selected.value.size
  const status = action === 'pause' ? 'paused' : 'active'
  try {
    await Promise.all(
      [...selected.value].map(id => api.patch(`/seller/products/${id}/status`, { status }))
    )
    await qc.invalidateQueries({ queryKey: ['seller-listings'] })
    selected.value.clear()
    ui.toastSuccess(`${count} anúncio${count !== 1 ? 's' : ''} atualizado${count !== 1 ? 's' : ''}.`)
  } catch {
    ui.toastError('Não foi possível executar a ação.')
  } finally {
    bulkLoading.value = false
  }
}

// Ações rápidas por produto
const openMenuId   = ref(null)
const quickLoading = ref(null)

function toggleMenu(id) {
  openMenuId.value = openMenuId.value === id ? null : id
}

async function quickAction(product, action) {
  openMenuId.value = null
  quickLoading.value = product.id
  try {
    if (action === 'delete') {
      await api.delete(`/seller/products/${product.id}`)
      ui.toastSuccess('Anúncio excluído.')
    } else {
      const status = action === 'pause' ? 'paused' : 'active'
      await api.patch(`/seller/products/${product.id}/status`, { status })
      ui.toastSuccess(action === 'pause' ? 'Anúncio pausado.' : 'Anúncio ativado.')
    }
    await qc.invalidateQueries({ queryKey: ['seller-listings'] })
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Não foi possível executar a ação.')
  } finally {
    quickLoading.value = null
  }
}
</script>

<template>
  <div class="flex flex-col gap-6" @click="openMenuId = null">
    <!-- Header -->
    <div class="flex items-center justify-between flex-wrap gap-3">
      <div>
        <h1 class="font-display text-3xl" style="color: var(--color-ink)">Meus anúncios</h1>
        <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          {{ plan.listingsUsed }}{{ plan.isUnlimitedListings ? '' : ` / ${plan.listingsLimit}` }} anúncios ativos
          <span v-if="!plan.isUnlimitedListings" class="ml-1">(plano {{ plan.currentPlanSlug }})</span>
        </p>
      </div>
      <div class="flex items-center gap-2">
        <RouterLink
          v-if="!plan.listingsAtLimit"
          :to="{ name: 'seller-listing-new' }"
          class="flex items-center gap-2 px-4 py-2.5 text-sm font-medium hover:shadow-offset transition-all"
          style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
        >
          + Novo anúncio
        </RouterLink>
        <button
          v-else
          class="px-4 py-2.5 text-sm opacity-40 cursor-not-allowed"
          style="background-color: var(--color-hairline); color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-ui)"
          title="Limite de anúncios atingido"
          disabled
        >
          + Novo anúncio
        </button>
      </div>
    </div>

    <!-- Aviso de limite -->
    <PlanUpgradePrompt
      v-if="plan.listingsAtLimit"
      feature="Mais anúncios ativos"
      upgrade-to="pro"
    />

    <!-- Barra de uso -->
    <div v-if="!plan.isUnlimitedListings" class="flex items-center gap-3">
      <div class="flex-1 h-1.5 overflow-hidden" style="background-color: var(--color-hairline); border-radius: 9999px">
        <div
          class="h-full transition-all"
          :style="`
            width: ${Math.min(100, (plan.listingsUsed / plan.listingsLimit) * 100)}%;
            background-color: ${plan.listingsAtLimit ? 'var(--color-accent)' : 'var(--color-verified)'};
            border-radius: 9999px
          `"
        />
      </div>
      <span class="text-xs shrink-0" style="font-family: var(--font-mono); color: var(--color-ink-muted)">
        {{ plan.listingsUsed }} / {{ plan.listingsLimit }}
      </span>
    </div>

    <!-- Filtros de status -->
    <div class="flex gap-2 flex-wrap">
      <button
        v-for="f in STATUS_FILTERS"
        :key="f.value"
        class="text-xs px-3 py-1.5 border transition-all"
        :style="statusFilter === f.value
          ? 'border-color: var(--color-ink); background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
          : 'border-color: var(--color-hairline); color: var(--color-ink-muted); border-radius: var(--radius)'"
        style="font-family: var(--font-ui)"
        @click="statusFilter = f.value; selected.clear()"
      >
        {{ f.label }}
      </button>
    </div>

    <!-- Ações em massa -->
    <div v-if="selected.size > 0" class="flex items-center gap-3 p-3 border" style="border-color: var(--color-ink); border-radius: var(--radius); background-color: var(--color-surface)">
      <span class="text-sm" style="color: var(--color-ink); font-family: var(--font-ui)">
        {{ selected.size }} selecionado{{ selected.size !== 1 ? 's' : '' }}
      </span>
      <AppButton variant="secondary" size="sm" :loading="bulkLoading" @click="bulkAction('activate')">Ativar</AppButton>
      <AppButton variant="secondary" size="sm" :loading="bulkLoading" @click="bulkAction('pause')">Pausar</AppButton>
      <AppButton variant="ghost" size="sm" @click="selected.clear()">Cancelar</AppButton>
    </div>

    <!-- Loading -->
    <div v-if="isLoading" class="flex flex-col gap-3">
      <AppSkeleton v-for="i in 5" :key="i" height="72px" />
    </div>

    <!-- Vazio -->
    <div v-else-if="!data?.length" class="py-16 text-center">
      <p class="font-display text-2xl mb-4" style="color: var(--color-ink)">Nenhum anúncio</p>
      <RouterLink :to="{ name: 'seller-listing-new' }" class="text-sm underline" style="color: var(--color-accent)">Criar o primeiro anúncio</RouterLink>
    </div>

    <!-- Lista de anúncios -->
    <div v-else class="flex flex-col gap-2">
      <!-- Cabeçalho -->
      <div class="hidden md:grid items-center gap-4 px-3 py-2 text-xs font-semibold tracking-wider uppercase" style="grid-template-columns: 24px 56px 1fr 80px 100px 80px; color: var(--color-ink-muted); font-family: var(--font-ui)">
        <input type="checkbox" :checked="allSelected" @change="toggleAll" />
        <span></span>
        <span>Peça</span>
        <span>Preço</span>
        <span>Status</span>
        <span>Ações</span>
      </div>

      <div
        v-for="product in data"
        :key="product.id"
        class="border grid items-center gap-4 px-3 py-3 transition-colors"
        :style="selected.has(product.id)
          ? 'border-color: var(--color-ink); border-radius: var(--radius); background-color: var(--color-surface)'
          : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
        style="grid-template-columns: 24px 56px 1fr 80px 100px 80px"
      >
        <input type="checkbox" :checked="selected.has(product.id)" @change="toggleSelect(product.id)" />

        <!-- Miniatura -->
        <div class="w-14 h-14 overflow-hidden" style="background-color: var(--color-hairline); border-radius: var(--radius)">
          <img v-if="product.cover_image" :src="product.cover_image" :alt="product.title" class="w-full h-full object-cover" />
        </div>

        <!-- Info -->
        <div class="min-w-0">
          <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ product.brand?.name }}</p>
          <p class="text-sm truncate" style="color: var(--color-ink); font-family: var(--font-ui)">{{ product.title }}</p>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ formatLotCode(product.id) }}</p>
          <p v-if="product.rejection_reason" class="text-xs mt-0.5 truncate" style="color: var(--color-accent); font-family: var(--font-ui)" :title="product.rejection_reason">
            Motivo: {{ product.rejection_reason }}
          </p>
          <p v-if="product.suspension_reason" class="text-xs mt-0.5 truncate" style="color: var(--color-accent); font-family: var(--font-ui)" :title="product.suspension_reason">
            Motivo: {{ product.suspension_reason }}
          </p>
        </div>

        <!-- Preço -->
        <p class="font-display text-base" style="color: var(--color-accent)">{{ formatCurrency(product.price) }}</p>

        <!-- Status -->
        <AppBadge :variant="STATUS_BADGE[product.status]?.variant ?? 'default'">
          {{ STATUS_BADGE[product.status]?.label ?? product.status }}
        </AppBadge>

        <!-- Ações -->
        <div class="relative flex items-center justify-end gap-0.5">
          <span v-if="quickLoading === product.id" class="text-xs px-2" style="color: var(--color-ink-muted); font-family: var(--font-mono)">...</span>
          <template v-else>
            <button
              class="w-7 h-7 flex items-center justify-center rounded transition-colors hover:bg-surface"
              style="color: var(--color-ink-muted)"
              title="Ações"
              @click.stop="toggleMenu(product.id)"
            >⚙</button>
            <button
              class="w-7 h-7 flex items-center justify-center rounded transition-colors hover:bg-surface"
              style="color: var(--color-accent)"
              title="Excluir"
              @click.stop="quickAction(product, 'delete')"
            >🗑</button>
          </template>

          <!-- Popup de ações -->
          <div
            v-if="openMenuId === product.id"
            class="absolute right-0 top-8 z-20 border shadow-md py-1"
            style="background-color: var(--color-paper); border-color: var(--color-hairline); border-radius: var(--radius); min-width: 140px"
            @click.stop
          >
            <RouterLink
              :to="{ name: 'seller-listing-edit', params: { id: product.id } }"
              class="flex items-center gap-2 px-3 py-2 text-xs w-full hover:bg-surface transition-colors"
              style="color: var(--color-ink); font-family: var(--font-ui)"
              @click="openMenuId = null"
            >✏ Editar</RouterLink>
            <button
              v-if="product.status === 'active'"
              class="flex items-center gap-2 px-3 py-2 text-xs w-full text-left hover:bg-surface transition-colors"
              style="color: var(--color-ink); font-family: var(--font-ui)"
              @click="quickAction(product, 'pause')"
            >⏸ Pausar</button>
            <button
              v-else-if="product.status === 'paused'"
              class="flex items-center gap-2 px-3 py-2 text-xs w-full text-left hover:bg-surface transition-colors"
              style="color: var(--color-ink); font-family: var(--font-ui)"
              @click="quickAction(product, 'activate')"
            >▶ Ativar</button>
            <a
              :href="`/peca/${product.slug}`"
              target="_blank"
              class="flex items-center gap-2 px-3 py-2 text-xs w-full hover:bg-surface transition-colors"
              style="color: var(--color-ink); font-family: var(--font-ui)"
              @click="openMenuId = null"
            >👁 Ver no site</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
