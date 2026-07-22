<script setup>
import { ref } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import AddressForm from '@/components/checkout/AddressForm.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { useUiStore } from '@/stores/ui'
import api from '@/lib/api'

const ui = useUiStore()
const qc = useQueryClient()

const { data: addresses, isLoading } = useQuery({
  queryKey: ['addresses'],
  queryFn: () => api.get('/me/addresses').then(r => r.data.data ?? r.data ?? []).catch(() => []),
})

const showForm = ref(false)
const editId   = ref(null)
const form     = ref({})
const saving   = ref(false)
const formErrors = ref({})

function openNew() {
  editId.value  = null
  form.value    = {}
  showForm.value = true
}

function openEdit(address) {
  editId.value  = address.id
  form.value    = { ...address }
  showForm.value = true
}

async function save() {
  saving.value = true
  formErrors.value = {}
  try {
    if (editId.value) {
      await api.put(`/me/addresses/${editId.value}`, form.value)
    } else {
      await api.post('/me/addresses', form.value)
    }
    ui.toastSuccess('Endereço salvo!')
    await qc.invalidateQueries({ queryKey: ['addresses'] })
    showForm.value = false
  } catch (err) {
    if (err.response?.status === 422) formErrors.value = err.response.data.errors ?? {}
    else ui.toastError('Erro ao salvar endereço.')
  } finally {
    saving.value = false
  }
}

const deletingId = ref(null)
async function deleteAddress(id) {
  deletingId.value = id
  try {
    await api.delete(`/me/addresses/${id}`)
    await qc.invalidateQueries({ queryKey: ['addresses'] })
    ui.toastSuccess('Endereço removido.')
  } catch {
    ui.toastError('Não foi possível remover o endereço.')
  } finally {
    deletingId.value = null
  }
}

async function setDefault(id) {
  try {
    await api.post(`/me/addresses/${id}/default`)
    await qc.invalidateQueries({ queryKey: ['addresses'] })
  } catch {
    ui.toastError('Erro ao definir endereço padrão.')
  }
}
</script>

<template>
  <div class="flex flex-col gap-6 max-w-2xl">
    <div class="flex items-center justify-between">
      <h1 class="font-display text-3xl" style="color: var(--color-ink)">Endereços</h1>
      <AppButton variant="secondary" size="sm" @click="openNew">+ Novo endereço</AppButton>
    </div>

    <div v-if="isLoading" class="flex flex-col gap-3">
      <AppSkeleton v-for="i in 2" :key="i" height="80px" />
    </div>

    <!-- Lista de endereços -->
    <div v-else class="flex flex-col gap-3">
      <div
        v-for="addr in addresses"
        :key="addr.id"
        class="border p-4 flex items-start justify-between gap-4"
        :style="addr.is_default
          ? 'border-color: var(--color-ink); border-radius: var(--radius)'
          : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
      >
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 mb-1">
            <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">{{ addr.recipient }}</p>
            <span v-if="addr.is_default" class="text-xs px-1.5 py-0.5" style="background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-mono)">PADRÃO</span>
          </div>
          <p class="text-xs leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            {{ addr.street }}, {{ addr.number }}
            <template v-if="addr.complement"> — {{ addr.complement }}</template>
            · {{ addr.district }} · {{ addr.city }}/{{ addr.state }} · CEP {{ addr.zipcode }}
          </p>
        </div>
        <div class="flex flex-col gap-1.5 shrink-0 items-end">
          <button class="text-xs hover:underline" style="color: var(--color-accent); font-family: var(--font-ui)" @click="openEdit(addr)">Editar</button>
          <button v-if="!addr.is_default" class="text-xs hover:underline" style="color: var(--color-ink-muted); font-family: var(--font-ui)" @click="setDefault(addr.id)">Tornar padrão</button>
          <button class="text-xs hover:underline" style="color: var(--color-ink-muted); font-family: var(--font-ui)" :disabled="deletingId === addr.id" @click="deleteAddress(addr.id)">
            {{ deletingId === addr.id ? 'Removendo...' : 'Remover' }}
          </button>
        </div>
      </div>

      <div v-if="!addresses?.length && !showForm" class="py-8 text-center">
        <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Nenhum endereço cadastrado.</p>
      </div>
    </div>

    <!-- Formulário inline -->
    <Transition name="fade">
      <div v-if="showForm" class="border p-5" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
        <div class="flex items-center justify-between mb-5">
          <h3 class="font-display text-xl" style="color: var(--color-ink)">
            {{ editId ? 'Editar endereço' : 'Novo endereço' }}
          </h3>
          <button class="text-sm hover:opacity-70" style="color: var(--color-ink-muted)" @click="showForm = false">✕</button>
        </div>
        <AddressForm v-model="form" :errors="formErrors" />
        <div class="flex gap-2 mt-5">
          <AppButton variant="ghost" @click="showForm = false">Cancelar</AppButton>
          <AppButton variant="primary" :loading="saving" @click="save">Salvar endereço</AppButton>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 200ms ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
