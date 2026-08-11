<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import CheckoutStepper from '@/components/checkout/CheckoutStepper.vue'
import AddressForm from '@/components/checkout/AddressForm.vue'
import ShippingSelector from '@/components/checkout/ShippingSelector.vue'
import PaymentMethods from '@/components/checkout/PaymentMethods.vue'
import OrderSummary from '@/components/checkout/OrderSummary.vue'
import PixDisplay from '@/components/checkout/PixDisplay.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { formatCurrency } from '@/lib/formatters'
import api from '@/lib/api'

const router = useRouter()
const cart = useCartStore()
const auth = useAuthStore()
const ui = useUiStore()

// ── Stepper ─────────────────────────────────────────
const STEPS = [
  { key: 'address', label: 'Dados' },
  { key: 'shipping', label: 'Frete' },
  { key: 'payment', label: 'Pagamento' },
  { key: 'review', label: 'Revisão' },
]
const currentStep = ref('address')

function goToStep(key) {
  const currentIdx = STEPS.findIndex((s) => s.key === currentStep.value)
  const targetIdx = STEPS.findIndex((s) => s.key === key)
  if (targetIdx <= currentIdx) currentStep.value = key
}

// ── Dados do checkout ────────────────────────────────
const address = ref({})
const addressErrors = ref({})

const shippingGroups = ref([])
const loadingShipping = ref(false)

const paymentData = ref({ method: 'pix' })

// ── Pix / Pedido criado ─────────────────────────────
const placingOrder = ref(false)
const order = ref(null)   // { code, pix_code, qr_code_url, expires_at, total }

// ── Carregar carrinho ───────────────────────────────
const loadingCart = ref(true)
onMounted(async () => {
  try {
    await cart.fetchCart()
  } finally {
    loadingCart.value = false
  }
})

// ── Cálculos ─────────────────────────────────────────
const shippingTotal = computed(() =>
  shippingGroups.value.reduce((sum, g) => {
    const sel = g.options.find((o) => o.id === g.selected)
    return sum + (sel?.price ?? 0)
  }, 0),
)

// ── Etapa 1: Endereço → Frete ───────────────────────
async function submitAddress() {
  addressErrors.value = {}

  // Validação mínima
  const required = ['full_name', 'cpf', 'whatsapp', 'recipient', 'zipcode', 'street', 'number', 'district', 'city', 'state']
  const missing = required.filter((k) => !address.value[k])
  if (missing.length) {
    missing.forEach((k) => (addressErrors.value[k] = 'Obrigatório'))
    return
  }

  loadingShipping.value = true
  currentStep.value = 'shipping'

  try {
    const { data } = await api.post('/shipping/quote', {
      zip_code:   address.value.zipcode,
      seller_ids: cart.groupedBySeller.map((g) => g.seller.id),
    })
    // Normaliza opções: backend usa price_cents + days, frontend usa price + delivery_days
    const quotes = data.quotes ?? {}
    shippingGroups.value = cart.groupedBySeller.map((g) => {
      const raw  = quotes[g.seller.id] ?? []
      const opts = raw.map((o) => ({ ...o, price: o.price_cents, delivery_days: o.days }))
      const options = opts.length ? opts : [{ id: 'default', name: 'Transportadora', price: 0, delivery_days: 7 }]
      return { seller: g.seller, options, selected: options[0].id }
    })
  } catch {
    ui.toastError('Erro ao calcular frete. Tente novamente.')
    currentStep.value = 'address'
  } finally {
    loadingShipping.value = false
  }
}

function selectShipping({ sellerId, optionId }) {
  const group = shippingGroups.value.find((g) => g.seller.id === sellerId)
  if (group) group.selected = optionId
}

// ── Etapa 3: Criar pedido ───────────────────────────
async function placeOrder() {
  placingOrder.value = true
  try {
    const a = address.value
    const { data } = await api.post('/checkout', {
      // Endereço inline com nomes canônicos do backend.
      address: {
        name:         a.recipient,
        phone:        a.whatsapp,
        zip_code:     a.zipcode,
        street:       a.street,
        number:       a.number,
        complement:   a.complement || null,
        neighborhood: a.district,
        city:         a.city,
        state:        a.state,
      },
      shipping: shippingGroups.value.map((g) => ({
        seller_id: g.seller.id,
        shipping_option_id: g.selected,
      })),
      payment_method: paymentData.value.method,
      card_token:     paymentData.value.card_token ?? null,
      coupon_code:    cart.coupon?.code ?? null,
    })

    // Normaliza o pedido para o PixDisplay (resource aninha os dados do Pix).
    const o = data.data
    order.value = {
      code:        o.code,
      total:       o.total_cents,
      pix_code:    o.payment?.pix_qr_code ?? null,
      qr_code_url: o.payment?.pix_qr_base64
        ? `data:image/png;base64,${o.payment.pix_qr_base64}`
        : null,
      expires_at:  o.payment?.pix_expiration ?? null,
    }

    if (paymentData.value.method === 'pix') {
      // Exibe o QR code — polling começa automaticamente em PixDisplay
      currentStep.value = 'pix'
    } else {
      // Cartão/boleto: redireciona para confirmação
      router.push({ name: 'order-confirmation', params: { code: order.value.code } })
    }
  } catch (err) {
    if (err.response?.status === 422) {
      ui.toastError(err.response.data?.message ?? 'Verifique os dados e tente novamente.')
    } else {
      ui.toastError('Não foi possível finalizar o pedido. Tente novamente.')
    }
  } finally {
    placingOrder.value = false
  }
}

function onPixPaid() {
  router.push({ name: 'order-confirmation', params: { code: order.value.code } })
}

function onPixExpired() {
  ui.toastError('O código PIX expirou. Por favor, refaça o pedido.')
  order.value = null
  currentStep.value = 'review'
}
</script>

<template>
  <div class="py-6 px-4 md:px-0">

    <!-- Carregando carrinho -->
    <div v-if="loadingCart" class="flex flex-col gap-4 max-w-lg mx-auto">
      <AppSkeleton height="40px" />
      <AppSkeleton height="300px" />
    </div>

    <!-- Carrinho vazio -->
    <div v-else-if="!cart.items.length" class="text-center py-20">
      <p class="font-display text-3xl mb-4" style="color: var(--color-ink)">Sua sacola está vazia</p>
      <RouterLink to="/buscar" class="text-sm underline" style="color: var(--color-accent)">Voltar às peças</RouterLink>
    </div>

    <!-- PIX aguardando pagamento (fora do stepper) -->
    <div v-else-if="currentStep === 'pix' && order">
      <div class="max-w-md mx-auto">
        <PixDisplay
          :pix-code="order.pix_code"
          :qr-code-url="order.qr_code_url"
          :amount="order.total"
          :expires-at="order.expires_at"
          :order-id="order.code"
          @paid="onPixPaid"
          @expired="onPixExpired"
        />
      </div>
    </div>

    <!-- Checkout normal (steps) -->
    <template v-else>
      <!-- Voltar à sacola -->
      <RouterLink
        to="/sacola"
        class="inline-flex items-center gap-1.5 text-xs mb-6 hover:underline"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
      >
        ← Voltar à sacola
      </RouterLink>

      <!-- Stepper -->
      <div class="mb-8 max-w-2xl mx-auto md:mx-0">
        <CheckoutStepper :steps="STEPS" :current="currentStep" @go="goToStep" />
      </div>

      <div class="flex flex-col md:flex-row gap-8 items-start">

        <!-- Coluna de conteúdo do step atual -->
        <div class="flex-1 min-w-0">

          <!-- ── Step 1: Dados + Endereço ── -->
          <div v-if="currentStep === 'address'">
            <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Dados pessoais e endereço</h2>
            <AddressForm v-model="address" :errors="addressErrors" />

            <!-- Compra como convidado -->
            <div v-if="!auth.isAuthenticated" class="mt-4 p-4 border" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
              <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                Comprando como convidado. <RouterLink :to="{ name: 'login', query: { redirect: '/checkout' } }" class="underline" style="color: var(--color-ink)">Entrar</RouterLink> para salvar seus dados.
              </p>
            </div>

            <div class="md:hidden mt-6">
              <OrderSummary :groups="cart.groupedBySeller" :shipping-total="shippingTotal" :discount="cart.coupon?.discount ?? 0" :payment-method="paymentData.method ?? 'pix'" />
            </div>
            <AppButton variant="primary" size="lg" class="mt-6" @click="submitAddress">
              Continuar para frete →
            </AppButton>
          </div>

          <!-- ── Step 2: Frete ── -->
          <div v-else-if="currentStep === 'shipping'">
            <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Escolha o frete</h2>
            <ShippingSelector
              :groups="shippingGroups"
              :loading="loadingShipping"
              @select="selectShipping"
            />
            <div class="md:hidden mt-6">
              <OrderSummary :groups="cart.groupedBySeller" :shipping-total="shippingTotal" :discount="cart.coupon?.discount ?? 0" :payment-method="paymentData.method ?? 'pix'" />
            </div>
            <div class="flex gap-3 mt-6">
              <AppButton variant="ghost" @click="currentStep = 'address'">← Voltar</AppButton>
              <AppButton variant="primary" size="lg" @click="currentStep = 'payment'">
                Continuar para pagamento →
              </AppButton>
            </div>
          </div>

          <!-- ── Step 3: Pagamento ── -->
          <div v-else-if="currentStep === 'payment'">
            <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Forma de pagamento</h2>
            <PaymentMethods
              :total="cart.subtotal + shippingTotal"
              @update:model-value="paymentData = $event"
            />
            <div class="md:hidden mt-6">
              <OrderSummary :groups="cart.groupedBySeller" :shipping-total="shippingTotal" :discount="cart.coupon?.discount ?? 0" :payment-method="paymentData.method ?? 'pix'" />
            </div>
            <div class="flex gap-3 mt-6">
              <AppButton variant="ghost" @click="currentStep = 'shipping'">← Voltar</AppButton>
              <AppButton variant="primary" size="lg" @click="currentStep = 'review'">
                Revisar pedido →
              </AppButton>
            </div>
          </div>

          <!-- ── Step 4: Revisão ── -->
          <div v-else-if="currentStep === 'review'">
            <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Revisar e finalizar</h2>

            <!-- Endereço resumido -->
            <section class="mb-6 p-4 border" style="border-color: var(--color-hairline); border-radius: var(--radius)">
              <div class="flex items-center justify-between mb-2">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Entrega</p>
                <button class="text-xs underline" style="color: var(--color-accent); font-family: var(--font-ui)" @click="currentStep = 'address'">Alterar</button>
              </div>
              <p class="text-sm" style="color: var(--color-ink); font-family: var(--font-ui)">
                {{ address.recipient }} · {{ address.street }}, {{ address.number }}
                <template v-if="address.complement"> · {{ address.complement }}</template>
                · {{ address.city }}/{{ address.state }} · CEP {{ address.zipcode }}
              </p>
            </section>

            <!-- Pagamento resumido -->
            <section class="mb-6 p-4 border" style="border-color: var(--color-hairline); border-radius: var(--radius)">
              <div class="flex items-center justify-between mb-2">
                <p class="text-xs font-semibold uppercase tracking-wider" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Pagamento</p>
                <button class="text-xs underline" style="color: var(--color-accent); font-family: var(--font-ui)" @click="currentStep = 'payment'">Alterar</button>
              </div>
              <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">
                {{ paymentData.method === 'pix' ? 'PIX' : paymentData.method === 'card' ? 'Cartão de crédito' : 'Boleto bancário' }}
              </p>
              <p v-if="paymentData.method === 'pix'" class="text-xs" style="color: var(--color-verified); font-family: var(--font-ui)">
                Com 5% de desconto PIX
              </p>
            </section>

            <div class="md:hidden mb-6">
              <OrderSummary :groups="cart.groupedBySeller" :shipping-total="shippingTotal" :discount="cart.coupon?.discount ?? 0" :payment-method="paymentData.method ?? 'pix'" />
            </div>

            <!-- CTA final -->
            <AppButton
              variant="primary"
              size="lg"
              class="w-full"
              :loading="placingOrder"
              @click="placeOrder"
            >
              Confirmar e pagar {{ paymentData.method === 'pix'
                ? formatCurrency(Math.round((cart.subtotal + shippingTotal) * 0.95))
                : formatCurrency(cart.subtotal + shippingTotal) }}
            </AppButton>

            <p class="text-xs mt-3 text-center" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
              Ao confirmar você concorda com os <RouterLink to="/termos" class="underline">Termos de uso</RouterLink> e a <RouterLink to="/privacidade" class="underline">Política de privacidade</RouterLink>.
            </p>
          </div>
        </div>

        <!-- Resumo lateral fixo (desktop only — mobile exibe inline antes do CTA) -->
        <div class="hidden md:block md:w-80 shrink-0">
          <OrderSummary
            :groups="cart.groupedBySeller"
            :shipping-total="shippingTotal"
            :discount="cart.coupon?.discount ?? 0"
            :payment-method="paymentData.method ?? 'pix'"
          />
        </div>
      </div>
    </template>
  </div>
</template>
