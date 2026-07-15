<script setup>
import { ref } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useUiStore } from '@/stores/ui'
import { useAuthStore } from '@/stores/auth'
import { formatCurrency } from '@/lib/formatters'
import api from '@/lib/api'

const props = defineProps({
  product: { type: Object, required: true },
})

const emit = defineEmits(['close', 'sent'])

const ui = useUiStore()
const auth = useAuthStore()

const amount = ref('')
const loading = ref(false)
const error = ref('')

const minOffer = Math.round(props.product.price * 0.7)

async function submit() {
  error.value = ''
  const cents = Math.round(parseFloat(amount.value) * 100)
  if (!cents || cents < minOffer) {
    error.value = `Proposta mínima: ${formatCurrency(minOffer)}`
    return
  }
  if (!auth.isAuthenticated) {
    ui.toastError('Faça login para enviar uma proposta.')
    return
  }
  loading.value = true
  try {
    await api.post(`/products/${props.product.id}/offers`, { amount: cents })
    ui.toastSuccess('Proposta enviada! O vendedor será notificado.')
    emit('sent')
    emit('close')
  } catch (err) {
    error.value = err.response?.data?.message || 'Erro ao enviar proposta.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div
    class="border p-5"
    style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
  >
    <div class="flex items-center justify-between mb-4">
      <h3 class="font-display text-lg" style="color: var(--color-ink)">Fazer proposta</h3>
      <button class="text-sm hover:opacity-70" style="color: var(--color-ink-muted)" @click="$emit('close')">✕</button>
    </div>

    <p class="text-xs mb-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Preço atual: <strong style="color: var(--color-accent)">{{ formatCurrency(product.price) }}</strong>
      · Mínimo: {{ formatCurrency(minOffer) }}
    </p>

    <form class="flex flex-col gap-3" @submit.prevent="submit">
      <div class="flex items-center gap-2">
        <span class="text-sm font-display" style="color: var(--color-ink)">R$</span>
        <AppInput
          v-model="amount"
          type="number"
          placeholder="0,00"
          :error="error"
        />
      </div>

      <AppButton type="submit" variant="secondary" :loading="loading" class="w-full">
        Enviar proposta
      </AppButton>
    </form>

    <p class="text-xs mt-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      O vendedor tem 48 h para aceitar, recusar ou fazer contra-proposta.
    </p>
  </div>
</template>
