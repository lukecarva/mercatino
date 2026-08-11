<script setup>
import { computed } from 'vue'
import { formatCurrency } from '@/lib/formatters'

const props = defineProps({
  groups: { type: Array, default: () => [] },   // grupos do carrinho
  shippingTotal: { type: Number, default: 0 },
  discount: { type: Number, default: 0 },
  paymentMethod: { type: String, default: 'pix' },
  pixDiscount: { type: Number, default: 0.05 },
})

const subtotal = computed(() =>
  props.groups.reduce((sum, g) =>
    sum + g.items.reduce((s, i) => s + (i.price_cents ?? 0), 0), 0),
)

const total = computed(() => subtotal.value + props.shippingTotal - props.discount)

const pixTotal = computed(() => Math.round(total.value * (1 - props.pixDiscount)))

const finalTotal = computed(() =>
  props.paymentMethod === 'pix' ? pixTotal.value : total.value,
)
</script>

<template>
  <div
    class="p-5 border flex flex-col gap-4 sticky top-24"
    style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)"
  >
    <h3 class="font-display text-lg" style="color: var(--color-ink)">Resumo do pedido</h3>

    <!-- Itens por grupo/vendedor -->
    <div class="flex flex-col gap-3">
      <div v-for="group in groups" :key="group.seller.id">
        <p class="text-xs font-semibold mb-1.5" style="color: var(--color-ink-muted); font-family: var(--font-ui); text-transform: uppercase; letter-spacing: 0.05em">
          {{ group.seller.store_name }}
        </p>
        <div v-for="item in group.items" :key="item.id" class="flex items-center gap-2.5 mb-1.5">
          <div
            class="w-12 h-12 shrink-0 overflow-hidden"
            style="background-color: var(--color-hairline); border-radius: var(--radius)"
          >
            <img
              v-if="item.cover_image"
              :src="item.cover_image"
              :alt="item.title"
              class="w-full h-full object-cover"
            />
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-xs leading-tight line-clamp-2" style="color: var(--color-ink); font-family: var(--font-ui)">
              {{ item.title }}
            </p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ formatCurrency(item.price_cents ?? 0) }}
            </p>
          </div>
        </div>
      </div>
    </div>

    <div class="hairline-t pt-3 flex flex-col gap-2">
      <div class="flex justify-between text-sm" style="font-family: var(--font-ui)">
        <span style="color: var(--color-ink-muted)">Subtotal</span>
        <span style="color: var(--color-ink)">{{ formatCurrency(subtotal) }}</span>
      </div>
      <div class="flex justify-between text-sm" style="font-family: var(--font-ui)">
        <span style="color: var(--color-ink-muted)">Frete</span>
        <span :style="shippingTotal === 0 ? 'color: var(--color-verified)' : 'color: var(--color-ink)'">
          {{ shippingTotal === 0 ? 'Grátis' : formatCurrency(shippingTotal) }}
        </span>
      </div>
      <div v-if="discount > 0" class="flex justify-between text-sm" style="font-family: var(--font-ui)">
        <span style="color: var(--color-verified)">Desconto</span>
        <span style="color: var(--color-verified)">−{{ formatCurrency(discount) }}</span>
      </div>
      <div v-if="paymentMethod === 'pix'" class="flex justify-between text-sm" style="font-family: var(--font-ui)">
        <span style="color: var(--color-verified)">Desconto PIX ({{ Math.round(pixDiscount * 100) }}%)</span>
        <span style="color: var(--color-verified)">−{{ formatCurrency(total - pixTotal) }}</span>
      </div>
    </div>

    <!-- Total final -->
    <div class="hairline-t pt-3 flex justify-between items-baseline">
      <span class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">Total</span>
      <span class="font-display text-2xl" style="color: var(--color-accent)">{{ formatCurrency(finalTotal) }}</span>
    </div>

    <!-- Escrow -->
    <p class="text-xs leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      🔒 Pagamento protegido — liberado ao vendedor só após confirmação de entrega.
    </p>
  </div>
</template>
