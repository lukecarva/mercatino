<script setup>
import { ref, computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import PlanBadge from '@/components/seller/PlanBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { formatCurrency } from '@/lib/formatters'
import api from '@/lib/api'

const auth = useAuthStore()

const plans = ref([])
const isLoading = ref(true)

// Normaliza o formato da API para o formato esperado pelos componentes
function normalizePlan(p) {
  const featArr = Array.isArray(p.features) ? p.features.join(' ').toLowerCase() : ''
  return {
    ...p,
    // API retorna "18.00" (percentual), componentes esperam 0.18 (fração)
    commission_rate: parseFloat(p.commission_rate) / 100,
    features: {
      coupons:          featArr.includes('cup'),
      analytics:        featArr.includes('analytic'),
      priority_support: featArr.includes('priorit'),
    },
  }
}

onMounted(async () => {
  try {
    const { data } = await api.get('/plans')
    plans.value = (data.data ?? data).map(normalizePlan)
  } catch {
    // fallback vazio — não mostra mock em produção
    plans.value = []
  } finally {
    isLoading.value = false
  }
})

// Simulador de economia
const gmvInput = ref('')
const gmvCents = computed(() => Math.round(parseFloat(gmvInput.value || '0') * 100))

function monthlyFee(plan) {
  if (!gmvCents.value || !plan) return null
  return Math.round(gmvCents.value * plan.commission_rate)
}

function savings(from, to) {
  if (!plans.value || !gmvCents.value) return null
  const fromPlan = plans.value.find(p => p.slug === from)
  const toPlan   = plans.value.find(p => p.slug === to)
  if (!fromPlan || !toPlan) return null
  const diff = monthlyFee(fromPlan) - monthlyFee(toPlan)
  return diff > 0 ? diff : null
}

const FEATURES = [
  { key: 'commission',    label: 'Comissão por venda',    format: p => `${(p.commission_rate * 100).toFixed(0)}%` },
  { key: 'listings',      label: 'Anúncios ativos',       format: p => p.max_active_listings ?? 'Ilimitados' },
  { key: 'boosts',        label: 'Destaques por ciclo',   format: p => p.included_boosts_per_cycle },
  { key: 'withdrawal',    label: 'Saque mínimo',          format: p => p.withdrawal_min_cents ? formatCurrency(p.withdrawal_min_cents) : '—' },
  { key: 'frequency',     label: 'Frequência de saque',   format: p => p.withdrawal_frequency ?? '—' },
  { key: 'coupons',       label: 'Cupons próprios',       format: p => p.features?.coupons ? '✓' : '—' },
  { key: 'analytics',     label: 'Analytics avançado',    format: p => p.features?.analytics ? '✓' : '—' },
  { key: 'support',       label: 'Suporte prioritário',   format: p => p.features?.priority_support ? '✓' : '—' },
]

const FAQ = [
  { q: 'Posso trocar de plano a qualquer momento?', a: 'Sim. Upgrade tem efeito imediato; downgrade vale a partir do próximo ciclo de cobrança.' },
  { q: 'O que acontece com meus anúncios se eu fizer downgrade?', a: 'Anúncios além do limite do novo plano são pausados automaticamente. Você escolhe quais reativar após ajustar a quantidade.' },
  { q: 'A comissão muda em pedidos já feitos?', a: 'Não. A comissão de cada venda é travada no momento da compra — mudanças de plano só afetam vendas futuras.' },
  { q: 'Há fidelidade ou multa de cancelamento?', a: 'Não. Você pode cancelar a qualquer momento sem multa. O plano vigora até o fim do período pago.' },
]

const openFaq = ref(null)
</script>

<template>
  <div class="max-w-[1440px] mx-auto px-4 md:px-8 py-12">

    <!-- Hero -->
    <div class="text-center mb-16">
      <p class="font-mono text-xs tracking-widest uppercase mb-4" style="color: var(--color-ink-muted)">PARA VENDEDORES</p>
      <h1 class="font-display text-5xl md:text-6xl mb-4" style="color: var(--color-ink)">
        Planos para cada volume
      </h1>
      <p class="text-base max-w-lg mx-auto leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Comece grátis no Vitrine e evolua conforme suas vendas crescem. Comissão menor, mais anúncios, mais controle.
      </p>
    </div>

    <!-- Cards de planos -->
    <div v-if="isLoading" class="grid md:grid-cols-3 gap-6 mb-16">
      <AppSkeleton v-for="i in 3" :key="i" height="360px" />
    </div>

    <div v-else class="grid md:grid-cols-3 gap-6 mb-16">
      <div
        v-for="(plan, i) in plans"
        :key="plan.slug"
        class="border p-6 flex flex-col gap-4 relative"
        :style="i === 1
          ? 'border-color: var(--color-ink); border-radius: var(--radius); box-shadow: 6px 6px 0 var(--color-ink)'
          : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
      >
        <!-- Popular badge -->
        <span
          v-if="i === 1"
          class="absolute -top-3 left-1/2 -translate-x-1/2 text-xs px-3 py-0.5 whitespace-nowrap"
          style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-mono)"
        >MAIS POPULAR</span>

        <div>
          <PlanBadge :slug="plan.slug" class="mb-3" />
          <p class="font-display text-4xl" style="color: var(--color-ink)">
            {{ plan.price_month_cents ? formatCurrency(plan.price_month_cents) : 'Grátis' }}
          </p>
          <p v-if="plan.price_month_cents" class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">/mês</p>
        </div>

        <ul class="flex flex-col gap-2 flex-1 text-sm" style="font-family: var(--font-ui)">
          <li class="flex items-center gap-2">
            <span style="color: var(--color-verified)">✓</span>
            <span style="color: var(--color-ink)"><strong>{{ (plan.commission_rate * 100).toFixed(0) }}%</strong> de comissão</span>
          </li>
          <li class="flex items-center gap-2">
            <span style="color: var(--color-verified)">✓</span>
            <span style="color: var(--color-ink)"><strong>{{ plan.max_active_listings ?? 'Ilimitados' }}</strong> anúncios ativos</span>
          </li>
          <li class="flex items-center gap-2">
            <span style="color: var(--color-verified)">✓</span>
            <span style="color: var(--color-ink)"><strong>{{ plan.included_boosts_per_cycle }}</strong> destaque{{ plan.included_boosts_per_cycle !== 1 ? 's' : '' }}/ciclo</span>
          </li>
          <li v-if="plan.features?.coupons" class="flex items-center gap-2">
            <span style="color: var(--color-verified)">✓</span>
            <span style="color: var(--color-ink)">Cupons próprios</span>
          </li>
          <li v-if="plan.features?.analytics" class="flex items-center gap-2">
            <span style="color: var(--color-verified)">✓</span>
            <span style="color: var(--color-ink)">Analytics avançado</span>
          </li>
          <li v-if="plan.features?.priority_support" class="flex items-center gap-2">
            <span style="color: var(--color-verified)">✓</span>
            <span style="color: var(--color-ink)">Suporte prioritário</span>
          </li>
        </ul>

        <!-- Economia do simulador -->
        <div v-if="gmvCents && savings('vitrine', plan.slug)" class="text-xs py-2 px-3" style="background-color: var(--color-paper); border-radius: var(--radius); color: var(--color-verified); font-family: var(--font-ui)">
          Economize <strong>{{ formatCurrency(savings('vitrine', plan.slug)) }}/mês</strong> vs. Vitrine
        </div>

        <component
          :is="auth.isAuthenticated ? 'button' : RouterLink"
          :to="!auth.isAuthenticated ? { name: 'register' } : undefined"
          class="w-full flex items-center justify-center py-3 text-sm font-medium transition-all hover:shadow-offset"
          :style="i === 1
            ? 'background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)'
            : 'border: 1px solid var(--color-ink); color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-ui)'"
        >
          {{ plan.price_month_cents ? `Assinar ${plan.name}` : 'Começar grátis' }}
        </component>
      </div>
    </div>

    <!-- Simulador -->
    <section class="mb-16 border p-6 md:p-10" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
      <h2 class="font-display text-3xl mb-2" style="color: var(--color-ink)">Simulador de economia</h2>
      <p class="text-sm mb-6" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Informe seu faturamento mensal esperado e veja o impacto da comissão em cada plano.
      </p>

      <div class="flex items-center gap-3 mb-8 max-w-xs">
        <span class="font-display text-2xl shrink-0" style="color: var(--color-ink)">R$</span>
        <input
          v-model="gmvInput"
          type="number"
          placeholder="5.000"
          class="flex-1 px-4 py-3 text-lg border outline-none"
          style="border-color: var(--color-ink); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
        />
        <span class="text-sm shrink-0" style="color: var(--color-ink-muted); font-family: var(--font-ui)">/mês</span>
      </div>

      <div v-if="gmvCents && plans.length" class="grid md:grid-cols-3 gap-4">
        <div
          v-for="plan in plans"
          :key="plan.slug"
          class="border p-4 text-center"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <PlanBadge :slug="plan.slug" class="mb-3" />
          <p class="text-xs mb-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Comissão paga</p>
          <p class="font-display text-2xl mb-1" style="color: var(--color-accent)">{{ formatCurrency(monthlyFee(plan)) }}</p>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Você recebe <strong style="color: var(--color-verified)">{{ formatCurrency(gmvCents - monthlyFee(plan)) }}</strong>
          </p>
        </div>
      </div>
    </section>

    <!-- Tabela comparativa -->
    <section class="mb-16">
      <h2 class="font-display text-3xl mb-8" style="color: var(--color-ink)">Comparativo completo</h2>
      <div v-if="plans.length" class="overflow-x-auto">
        <table class="w-full text-sm" style="font-family: var(--font-ui); border-collapse: collapse">
          <thead>
            <tr>
              <th class="text-left py-3 pr-6 text-xs font-semibold tracking-wider uppercase" style="color: var(--color-ink-muted); border-bottom: 1px solid var(--color-hairline)">Feature</th>
              <th v-for="plan in plans" :key="plan.slug" class="py-3 px-4 text-center" style="border-bottom: 1px solid var(--color-hairline)">
                <PlanBadge :slug="plan.slug" />
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="feat in FEATURES" :key="feat.key" class="hairline-b">
              <td class="py-3 pr-6 text-xs" style="color: var(--color-ink-muted)">{{ feat.label }}</td>
              <td v-for="plan in plans" :key="plan.slug" class="py-3 px-4 text-center text-xs font-semibold" style="color: var(--color-ink); font-family: var(--font-mono)">
                {{ feat.format(plan) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- FAQ -->
    <section class="mb-16">
      <h2 class="font-display text-3xl mb-8" style="color: var(--color-ink)">Perguntas frequentes</h2>
      <div class="flex flex-col gap-2">
        <div
          v-for="(item, i) in FAQ"
          :key="i"
          class="border"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <button
            class="w-full text-left px-5 py-4 flex items-center justify-between gap-4"
            @click="openFaq = openFaq === i ? null : i"
          >
            <span class="text-sm font-medium" style="color: var(--color-ink); font-family: var(--font-ui)">{{ item.q }}</span>
            <span class="shrink-0 text-sm" style="color: var(--color-ink-muted)">{{ openFaq === i ? '−' : '+' }}</span>
          </button>
          <Transition name="expand">
            <div v-if="openFaq === i" class="px-5 pb-4 hairline-t pt-3">
              <p class="text-sm leading-relaxed" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ item.a }}</p>
            </div>
          </Transition>
        </div>
      </div>
    </section>

    <!-- CTA final -->
    <div class="text-center hairline-t pt-16">
      <h2 class="font-display text-4xl mb-4" style="color: var(--color-ink)">Pronto para começar?</h2>
      <p class="text-sm mb-8" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Crie sua conta grátis e publique seu primeiro anúncio hoje.</p>
      <RouterLink
        :to="auth.isAuthenticated ? { name: 'seller-listing-new' } : { name: 'register' }"
        class="inline-flex items-center px-8 py-4 text-base font-medium hover:shadow-offset transition-all"
        style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
      >
        {{ auth.isAuthenticated ? 'Criar primeiro anúncio →' : 'Começar a vender →' }}
      </RouterLink>
    </div>

    <div class="h-16 md:h-0" />
  </div>
</template>

<style scoped>
.expand-enter-active, .expand-leave-active { transition: all 200ms ease; overflow: hidden; }
.expand-enter-from, .expand-leave-to { max-height: 0; opacity: 0; }
.expand-enter-to, .expand-leave-from { max-height: 300px; opacity: 1; }
</style>
