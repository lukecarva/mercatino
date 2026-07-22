<script setup>
import { ref, computed } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { formatCurrency } from '@/lib/formatters'
import { usePlanStore } from '@/stores/plan'
import api from '@/lib/api'
import { useUiStore } from '@/stores/ui'

const props = defineProps({
  available: { type: Number, required: true },
})

const emit = defineEmits(['close', 'success'])

const plan = usePlanStore()
const ui = useUiStore()

const amount = ref('')
const pixKey = ref('')
const loading = ref(false)
const errors = ref({})

// Mínimo de saque por plano
const MIN_BY_PLAN = { vitrine: 5000, pro: 2000, atelier: 1000 }
const minAmount = computed(() => MIN_BY_PLAN[plan.currentPlanSlug] ?? 5000)

async function submit() {
  errors.value = {}
  const cents = Math.round(parseFloat(amount.value.replace(',', '.')) * 100)

  if (!cents || cents < minAmount.value) {
    errors.value.amount = `Valor mínimo: ${formatCurrency(minAmount.value)}`
    return
  }
  if (cents > props.available) {
    errors.value.amount = 'Valor maior que o saldo disponível'
    return
  }
  if (!pixKey.value.trim()) {
    errors.value.pix_key = 'Informe a chave Pix'
    return
  }

  loading.value = true
  try {
    await api.post('/seller/withdrawals', {
      amount: cents,
      pix_key: pixKey.value.trim(),
      method: 'pix',
    })
    ui.toastSuccess('Saque solicitado! O processamento ocorre em até 1 dia útil.')
    emit('success')
    emit('close')
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors ?? {}
    } else {
      ui.toastError(err.response?.data?.message ?? 'Erro ao solicitar saque.')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <div class="flex items-center justify-between">
      <h3 class="font-display text-xl" style="color: var(--color-ink)">Solicitar saque</h3>
      <button class="text-sm hover:opacity-70" style="color: var(--color-ink-muted)" @click="$emit('close')">✕</button>
    </div>

    <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Disponível: <strong style="color: var(--color-verified)">{{ formatCurrency(available) }}</strong>
      · Mínimo (plano {{ plan.currentPlanSlug }}): {{ formatCurrency(minAmount) }}
    </p>

    <form class="flex flex-col gap-3" @submit.prevent="submit">
      <AppInput
        v-model="amount"
        type="number"
        label="Valor (R$)"
        placeholder="0,00"
        :error="errors.amount"
        required
      />
      <AppInput
        v-model="pixKey"
        label="Chave Pix"
        placeholder="CPF, e-mail, telefone ou chave aleatória"
        :error="errors.pix_key"
        required
      />
      <div class="flex gap-2">
        <AppButton type="button" variant="ghost" @click="$emit('close')">Cancelar</AppButton>
        <AppButton type="submit" variant="primary" :loading="loading">Solicitar</AppButton>
      </div>
    </form>
  </div>
</template>
