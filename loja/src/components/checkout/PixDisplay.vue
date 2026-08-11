<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useUiStore } from '@/stores/ui'
import { formatCurrency } from '@/lib/formatters'
import api from '@/lib/api'

const props = defineProps({
  pixCode: { type: String, required: true },      // copia-e-cola
  qrCodeUrl: { type: String, default: null },     // URL da imagem QR gerada pela API
  amount: { type: Number, required: true },       // centavos
  expiresAt: { type: String, required: true },    // ISO datetime
  orderId: { type: String, required: true },
})

const emit = defineEmits(['paid', 'expired'])

const ui = useUiStore()
const copied = ref(false)
const timeLeft = ref('')
let pollInterval = null
let countdownInterval = null

// Polling de status do pagamento (a cada 3s)
async function pollPaymentStatus() {
  try {
    // Modo cookie: a instância `api` já envia a sessão (withCredentials).
    const { data } = await api.get(`/payment-status/${props.orderId}`)
    if (data.payment_status === 'paid') {
      clearInterval(pollInterval)
      clearInterval(countdownInterval)
      emit('paid')
    }
  } catch { /* silently ignore */ }
}

// Contagem regressiva
function updateCountdown() {
  const diff = new Date(props.expiresAt) - Date.now()
  if (diff <= 0) {
    clearInterval(countdownInterval)
    clearInterval(pollInterval)
    timeLeft.value = '00:00'
    emit('expired')
    return
  }
  const min = Math.floor(diff / 60000)
  const sec = Math.floor((diff % 60000) / 1000)
  timeLeft.value = `${String(min).padStart(2, '0')}:${String(sec).padStart(2, '0')}`
}

onMounted(() => {
  updateCountdown()
  countdownInterval = setInterval(updateCountdown, 1000)
  pollInterval = setInterval(pollPaymentStatus, 3000)
})

onUnmounted(() => {
  clearInterval(pollInterval)
  clearInterval(countdownInterval)
})

async function copyCode() {
  try {
    await navigator.clipboard.writeText(props.pixCode)
    copied.value = true
    ui.toastSuccess('Código PIX copiado!')
    setTimeout(() => (copied.value = false), 3000)
  } catch {
    ui.toastError('Não foi possível copiar automaticamente.')
  }
}
</script>

<template>
  <div class="flex flex-col items-center gap-6 py-6">
    <!-- Status -->
    <div class="text-center">
      <p class="font-mono text-xs tracking-widest uppercase mb-2" style="color: var(--color-ink-muted)">
        AGUARDANDO PAGAMENTO
      </p>
      <p class="font-display text-4xl" style="color: var(--color-accent)">
        {{ formatCurrency(amount) }}
      </p>
    </div>

    <!-- QR Code -->
    <div
      class="border p-4"
      style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: white"
    >
      <img
        v-if="qrCodeUrl"
        :src="qrCodeUrl"
        alt="QR Code PIX"
        class="w-48 h-48"
      />
      <!-- Fallback placeholder -->
      <div
        v-else
        class="w-48 h-48 flex items-center justify-center"
        style="background-color: var(--color-hairline)"
      >
        <span class="text-xs" style="font-family: var(--font-mono); color: var(--color-ink-muted)">QR CODE</span>
      </div>
    </div>

    <!-- Instruções -->
    <ol class="text-sm text-left flex flex-col gap-1 max-w-xs w-full" style="color: var(--color-ink-muted); font-family: var(--font-ui); line-height: 1.6">
      <li>1. Abra o app do seu banco e acesse o PIX.</li>
      <li>2. Escolha <strong>Pagar com QR Code</strong> ou <strong>Copia e Cola</strong>.</li>
      <li>3. Confirme o valor e finalize o pagamento.</li>
    </ol>

    <!-- Copia e cola -->
    <div class="w-full max-w-sm">
      <p class="text-xs mb-2 text-center" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Ou copie o código:
      </p>
      <div
        class="flex gap-2 border p-2"
        style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
      >
        <p
          class="flex-1 text-xs truncate"
          style="font-family: var(--font-mono); color: var(--color-ink-muted)"
        >
          {{ pixCode.slice(0, 40) }}...
        </p>
        <button
          class="text-xs px-3 py-1 font-medium transition-all hover:shadow-offset"
          :style="copied
            ? 'background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius)'
            : 'background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'"
          style="font-family: var(--font-ui); shrink: 0"
          @click="copyCode"
        >
          {{ copied ? '✓ Copiado' : 'Copiar' }}
        </button>
      </div>
    </div>

    <!-- Contador de expiração -->
    <div class="flex items-center gap-2 text-sm" style="font-family: var(--font-mono); color: var(--color-ink-muted)">
      <span>Expira em</span>
      <span class="text-lg font-semibold" :style="timeLeft < '03:00' ? 'color: var(--color-accent)' : 'color: var(--color-ink)'">
        {{ timeLeft }}
      </span>
    </div>

    <!-- Animação de "verificando" -->
    <div class="flex items-center gap-2 text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      <span class="w-2 h-2 rounded-full animate-pulse" style="background-color: var(--color-verified)" />
      Verificando pagamento automaticamente...
    </div>
  </div>
</template>
