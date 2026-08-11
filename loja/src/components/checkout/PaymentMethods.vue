<script setup>
import { ref, computed } from 'vue'
import { formatCurrency } from '@/lib/formatters'

const props = defineProps({
  total: { type: Number, required: true },     // centavos
  pixDiscount: { type: Number, default: 0.05 }, // 5%
})

const emit = defineEmits(['update:modelValue'])

const method = ref('pix')
const installments = ref(1)
const cardNumber = ref('')
const cardName = ref('')
const cardExpiry = ref('')
const cardCvv = ref('')

const pixTotal = computed(() => Math.round(props.total * (1 - props.pixDiscount)))

const maxInstallments = computed(() => {
  // Parcelamento sem juros até 3x, com juros até 12x (regra simplificada)
  return 12
})

const installmentOptions = computed(() => {
  return Array.from({ length: maxInstallments.value }, (_, i) => {
    const n = i + 1
    const fee = n > 3 ? 1.0199 ** n : 1 // ~2% a.m. simulado
    const value = Math.round((props.total * fee) / n)
    return {
      n,
      label: n === 1
        ? `À vista — ${formatCurrency(props.total)}`
        : `${n}× de ${formatCurrency(value)}${n > 3 ? ' (com juros)' : ' sem juros'}`,
      total: Math.round(props.total * (n > 3 ? fee : 1)),
    }
  })
})

// Formata número de cartão: 1234 5678 9012 3456
function formatCard(e) {
  let v = e.target.value.replace(/\D/g, '').slice(0, 16)
  v = v.replace(/(.{4})/g, '$1 ').trim()
  cardNumber.value = v
}

// Formata validade: MM/AA
function formatExpiry(e) {
  let v = e.target.value.replace(/\D/g, '').slice(0, 4)
  if (v.length > 2) v = v.slice(0, 2) + '/' + v.slice(2)
  cardExpiry.value = v
}

// Emite dados para o pai sempre que algo mudar
function emitPayload() {
  emit('update:modelValue', {
    method: method.value,
    pix: method.value === 'pix' ? { discount: props.pixDiscount, total: pixTotal.value } : null,
    card: method.value === 'card' ? {
      number: cardNumber.value.replace(/\s/g, ''),
      name: cardName.value,
      expiry: cardExpiry.value,
      cvv: cardCvv.value,
      installments: installments.value,
    } : null,
  })
}
</script>

<template>
  <div class="flex flex-col gap-4">

    <!-- ── PIX (em primeiro, em destaque) ── -->
    <label
      class="cursor-pointer border p-4 flex gap-3 transition-all"
      :style="method === 'pix'
        ? 'border-color: var(--color-ink); background-color: var(--color-surface); border-radius: var(--radius)'
        : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
      @click="method = 'pix'; emitPayload()"
    >
      <span
        class="w-4 h-4 mt-0.5 border-2 rounded-full flex items-center justify-center shrink-0"
        :style="method === 'pix'
          ? 'border-color: var(--color-ink); background-color: var(--color-ink)'
          : 'border-color: var(--color-hairline)'"
      >
        <span v-if="method === 'pix'" class="w-1.5 h-1.5 rounded-full" style="background-color: var(--color-paper)" />
      </span>
      <div class="flex-1">
        <div class="flex items-center justify-between">
          <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">PIX</p>
          <span class="text-xs px-2 py-0.5 font-semibold" style="background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)">
            {{ Math.round(pixDiscount * 100) }}% OFF
          </span>
        </div>
        <p class="text-xs mt-0.5" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          Aprovação instantânea · pagamento em segundos
        </p>
        <p class="font-display text-xl mt-1" style="color: var(--color-accent)">
          {{ formatCurrency(pixTotal) }}
        </p>
        <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          economia de {{ formatCurrency(total - pixTotal) }}
        </p>
      </div>
    </label>

    <!-- ── Cartão de crédito ── -->
    <div>
      <label
        class="cursor-pointer border p-4 flex gap-3 transition-all"
        :style="method === 'card'
          ? 'border-color: var(--color-ink); background-color: var(--color-surface); border-radius: var(--radius)'
          : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
        @click="method = 'card'; emitPayload()"
      >
        <span
          class="w-4 h-4 mt-0.5 border-2 rounded-full flex items-center justify-center shrink-0"
          :style="method === 'card'
            ? 'border-color: var(--color-ink); background-color: var(--color-ink)'
            : 'border-color: var(--color-hairline)'"
        >
          <span v-if="method === 'card'" class="w-1.5 h-1.5 rounded-full" style="background-color: var(--color-paper)" />
        </span>
        <div>
          <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">Cartão de crédito</p>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Parcelamento em até 12× · Visa, Master, Elo, Amex</p>
        </div>
      </label>

      <!-- Formulário de cartão (expandido quando selecionado) -->
      <Transition name="expand">
        <div
          v-if="method === 'card'"
          class="border border-t-0 p-4 flex flex-col gap-3"
          style="border-color: var(--color-ink); border-radius: 0 0 var(--radius) var(--radius); background-color: var(--color-surface)"
        >
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            🔒 Seus dados de cartão são criptografados pelo gateway de pagamento (PCI-DSS) e nunca tocam nossos servidores.
          </p>

          <div>
            <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Número do cartão</label>
            <input
              :value="cardNumber"
              type="text"
              placeholder="0000 0000 0000 0000"
              maxlength="19"
              class="w-full px-3 py-2.5 text-sm outline-none border"
              style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-mono); color: var(--color-ink)"
              @input="formatCard"
              @change="emitPayload"
            />
          </div>

          <div>
            <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Nome no cartão</label>
            <input
              v-model="cardName"
              type="text"
              placeholder="Como está escrito no cartão"
              class="w-full px-3 py-2.5 text-sm outline-none border uppercase"
              style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
              @change="emitPayload"
            />
          </div>

          <div class="flex gap-3">
            <div class="flex-1">
              <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Validade</label>
              <input
                :value="cardExpiry"
                type="text"
                placeholder="MM/AA"
                maxlength="5"
                class="w-full px-3 py-2.5 text-sm outline-none border"
                style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-mono); color: var(--color-ink)"
                @input="formatExpiry"
                @change="emitPayload"
              />
            </div>
            <div class="w-24">
              <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">CVV</label>
              <input
                v-model="cardCvv"
                type="text"
                placeholder="123"
                maxlength="4"
                class="w-full px-3 py-2.5 text-sm outline-none border"
                style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-mono); color: var(--color-ink)"
                @change="emitPayload"
              />
            </div>
          </div>

          <div>
            <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Parcelamento</label>
            <select
              v-model="installments"
              class="w-full px-3 py-2.5 text-sm outline-none border"
              style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
              @change="emitPayload"
            >
              <option v-for="opt in installmentOptions" :key="opt.n" :value="opt.n">
                {{ opt.label }}
              </option>
            </select>
          </div>
        </div>
      </Transition>
    </div>

    <!-- ── Boleto ── -->
    <label
      class="cursor-pointer border p-4 flex gap-3 transition-all"
      :style="method === 'boleto'
        ? 'border-color: var(--color-ink); background-color: var(--color-surface); border-radius: var(--radius)'
        : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
      @click="method = 'boleto'; emitPayload()"
    >
      <span
        class="w-4 h-4 mt-0.5 border-2 rounded-full flex items-center justify-center shrink-0"
        :style="method === 'boleto'
          ? 'border-color: var(--color-ink); background-color: var(--color-ink)'
          : 'border-color: var(--color-hairline)'"
      >
        <span v-if="method === 'boleto'" class="w-1.5 h-1.5 rounded-full" style="background-color: var(--color-paper)" />
      </span>
      <div>
        <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">Boleto bancário</p>
        <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Vencimento em 3 dias úteis · aprovação em 1–2 dias após pagamento</p>
      </div>
    </label>

  </div>
</template>

<style scoped>
.expand-enter-active, .expand-leave-active { transition: all 200ms ease; overflow: hidden; }
.expand-enter-from, .expand-leave-to { max-height: 0; opacity: 0; }
.expand-enter-to, .expand-leave-from { max-height: 600px; opacity: 1; }
</style>
