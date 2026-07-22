<script setup>
import { ref, computed } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/AppButton.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import PlanBadge from '@/components/seller/PlanBadge.vue'
import BoostCreditsBar from '@/components/seller/BoostCreditsBar.vue'
import { usePlanStore } from '@/stores/plan'
import { useUiStore } from '@/stores/ui'
import { formatCurrency, formatDate } from '@/lib/formatters'
import api from '@/lib/api'
const plan = usePlanStore()
const ui   = useUiStore()
const qc   = useQueryClient()

// Normaliza commission_rate: API retorna "18.00" (percent string), template espera 0.18 (fração)
function normalizePlan(p) {
  const featArr = Array.isArray(p.features) ? p.features.join(' ').toLowerCase() : ''
  return {
    ...p,
    commission_rate: parseFloat(p.commission_rate) / 100,
    features: {
      coupons:          featArr.includes('cup'),
      analytics:        featArr.includes('analytic'),
      priority_support: featArr.includes('priorit'),
    },
  }
}

const { data: plans, isLoading: loadingPlans } = useQuery({
  queryKey: ['plans'],
  queryFn: () => api.get('/plans').then(r => (r.data.data ?? r.data ?? []).map(normalizePlan)).catch(() => []),
})

const { data: sub, isLoading: loadingSub } = useQuery({
  queryKey: ['seller-subscription'],
  queryFn: () => api.get('/seller/subscription').then(r => r.data.data ?? r.data).catch(() => null),
})

const { data: invoices } = useQuery({
  queryKey: ['seller-invoices'],
  queryFn: () => api.get('/seller/subscription/invoices').then(r => r.data.data ?? r.data).catch(() => null),
})

// Simulador: calcula economia com base no GMV do vendedor
const gmvInput = ref('')
const gmvCents = computed(() => Math.round(parseFloat(gmvInput.value || '0') * 100))

function savingsVsPlan(targetSlug) {
  if (!gmvCents.value || !plans.value) return null
  const current = plans.value.find(p => p.slug === plan.currentPlanSlug)
  const target  = plans.value.find(p => p.slug === targetSlug)
  if (!current || !target) return null
  const currentFee = gmvCents.value * current.commission_rate
  const targetFee  = gmvCents.value * target.commission_rate
  const diff = currentFee - targetFee
  return diff > 0 ? diff : null
}

// Upgrade
const upgrading = ref(false)
async function upgrade(planSlug) {
  upgrading.value = true
  try {
    const { data } = await api.post('/seller/subscription/upgrade', { plan_slug: planSlug })
    if (data.data?.checkout_url) {
      window.location.href = data.data.checkout_url
    } else {
      ui.toastSuccess('Plano atualizado com sucesso!')
      await qc.invalidateQueries({ queryKey: ['seller-subscription'] })
      await plan.fetchSubscription()
    }
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao fazer upgrade.')
  } finally {
    upgrading.value = false
  }
}

// Cancelamento
const showCancelConfirm = ref(false)
const cancelling = ref(false)
async function cancelPlan() {
  cancelling.value = true
  try {
    await api.delete('/seller/subscription')
    ui.toastSuccess('Assinatura cancelada. Seu plano vigora até o fim do período pago.')
    showCancelConfirm.value = false
    await qc.invalidateQueries({ queryKey: ['seller-subscription'] })
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao cancelar.')
  } finally {
    cancelling.value = false
  }
}

const PLAN_COLORS = {
  vitrine: { bg: 'var(--color-hairline)',     color: 'var(--color-ink-muted)' },
  pro:     { bg: 'var(--color-ink)',           color: 'var(--color-paper)'     },
  atelier: { bg: 'var(--color-verified-foil)', color: 'var(--color-paper)'     },
}
</script>

<template>
  <div class="flex flex-col gap-8 max-w-3xl">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Meu plano</h1>

    <!-- Plano atual -->
    <div v-if="loadingSub">
      <AppSkeleton height="120px" />
    </div>
    <div v-else class="border p-6" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
      <div class="flex items-start justify-between gap-4 flex-wrap mb-4">
        <div>
          <p class="text-xs font-semibold tracking-wider uppercase mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Plano atual</p>
          <div class="flex items-center gap-3">
            <PlanBadge :slug="plan.currentPlanSlug" />
            <span class="font-display text-2xl" style="color: var(--color-ink)">{{ sub?.plan?.name }}</span>
          </div>
        </div>
        <div class="text-right">
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Comissão</p>
          <p class="font-display text-3xl" style="color: var(--color-accent)">{{ (plan.commissionRate * 100).toFixed(0) }}%</p>
        </div>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mb-4">
        <div>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Anúncios ativos</p>
          <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-mono)">
            {{ plan.listingsUsed }}{{ plan.isUnlimitedListings ? ' (ilimitado)' : ` / ${plan.listingsLimit}` }}
          </p>
        </div>
        <div>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Renovação</p>
          <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-mono)">
            {{ sub?.subscription?.current_period_end ? formatDate(sub.subscription.current_period_end) : '—' }}
          </p>
        </div>
        <div>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Status</p>
          <p class="text-sm font-semibold" style="color: var(--color-verified); font-family: var(--font-mono)">
            {{ sub?.subscription?.status?.toUpperCase() ?? 'ATIVO' }}
          </p>
        </div>
      </div>

      <BoostCreditsBar />
    </div>

    <!-- Simulador de economia -->
    <div class="border p-5" style="border-color: var(--color-hairline); border-radius: var(--radius)">
      <h3 class="font-display text-xl mb-1" style="color: var(--color-ink)">Simulador de economia</h3>
      <p class="text-xs mb-4" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Informe seu faturamento mensal para ver quanto economizaria em outro plano.
      </p>
      <div class="flex items-center gap-3 max-w-xs">
        <span class="font-display text-lg shrink-0" style="color: var(--color-ink)">R$</span>
        <input
          v-model="gmvInput"
          type="number"
          placeholder="0,00 / mês"
          class="flex-1 px-3 py-2.5 text-sm border outline-none"
          style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
        />
      </div>
    </div>

    <!-- Cards dos outros planos -->
    <div v-if="loadingPlans" class="grid md:grid-cols-3 gap-4">
      <AppSkeleton v-for="i in 3" :key="i" height="200px" />
    </div>
    <div v-else class="grid md:grid-cols-3 gap-4">
      <div
        v-for="p in plans"
        :key="p.slug"
        class="border p-5 flex flex-col gap-3 relative"
        :style="`border-color: ${p.slug === plan.currentPlanSlug ? 'var(--color-ink)' : 'var(--color-hairline)'}; border-radius: var(--radius); background-color: var(--color-surface)`"
      >
        <!-- Badge atual -->
        <span
          v-if="p.slug === plan.currentPlanSlug"
          class="absolute -top-3 left-4 text-xs px-2 py-0.5"
          style="background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-mono)"
        >PLANO ATUAL</span>

        <div>
          <PlanBadge :slug="p.slug" class="mb-2" />
          <p class="font-display text-3xl" style="color: var(--color-ink)">
            {{ p.price_month_cents ? formatCurrency(p.price_month_cents) : 'Grátis' }}
            <span v-if="p.price_month_cents" class="text-sm font-ui" style="color: var(--color-ink-muted)">/mês</span>
          </p>
        </div>

        <ul class="flex flex-col gap-1.5 text-xs flex-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          <li>✓ {{ (p.commission_rate * 100).toFixed(0) }}% de comissão</li>
          <li>✓ {{ p.max_active_listings ?? 'Ilimitados' }} anúncios ativos</li>
          <li>✓ {{ p.included_boosts_per_cycle }} destaque{{ p.included_boosts_per_cycle !== 1 ? 's' : '' }}/ciclo</li>
          <li v-if="p.features?.coupons">✓ Cupons próprios</li>
          <li v-if="p.features?.analytics">✓ Analytics avançado</li>
        </ul>

        <!-- Economia (simulador) -->
        <div v-if="savingsVsPlan(p.slug) && p.slug !== plan.currentPlanSlug" class="text-xs py-2 px-3" style="background-color: var(--color-paper); border-radius: var(--radius); color: var(--color-verified); font-family: var(--font-ui)">
          Você economizaria <strong>{{ formatCurrency(savingsVsPlan(p.slug)) }}/mês</strong> em comissões
        </div>

        <AppButton
          v-if="p.slug !== plan.currentPlanSlug"
          variant="primary"
          class="w-full"
          :loading="upgrading"
          @click="upgrade(p.slug)"
        >
          Assinar {{ p.name }}
        </AppButton>
        <div v-else class="text-xs text-center py-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Plano vigente</div>
      </div>
    </div>

    <!-- Histórico de faturas -->
    <div v-if="invoices?.length">
      <h3 class="font-display text-xl mb-4" style="color: var(--color-ink)">Faturas</h3>
      <div class="flex flex-col gap-2">
        <div
          v-for="inv in invoices"
          :key="inv.id"
          class="flex items-center justify-between p-3 border"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <div>
            <p class="text-sm" style="color: var(--color-ink); font-family: var(--font-ui)">{{ formatDate(inv.period_start) }}</p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">{{ inv.status }}</p>
          </div>
          <div class="flex items-center gap-3">
            <p class="font-display text-base" style="color: var(--color-ink)">{{ formatCurrency(inv.amount) }}</p>
            <a v-if="inv.pdf_url" :href="inv.pdf_url" target="_blank" class="text-xs hover:underline" style="color: var(--color-ink-muted)">PDF</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Cancelar plano -->
    <div v-if="plan.currentPlanSlug !== 'vitrine'" class="hairline-t pt-6">
      <button
        class="text-sm hover:underline"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="showCancelConfirm = true"
      >
        Cancelar assinatura
      </button>
    </div>

    <!-- Confirm cancel modal -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="showCancelConfirm" class="fixed inset-0 z-50 flex items-center justify-center p-4">
          <div class="absolute inset-0" style="background: rgba(22,19,15,0.5)" @click="showCancelConfirm = false" />
          <div class="relative z-10 max-w-sm w-full border p-6" style="background-color: var(--color-surface); border-color: var(--color-hairline); border-radius: var(--radius); box-shadow: 6px 6px 0 var(--color-ink)">
            <h3 class="font-display text-xl mb-3" style="color: var(--color-ink)">Cancelar assinatura?</h3>
            <p class="text-sm mb-4" style="color: var(--color-ink-muted); font-family: var(--font-ui); line-height: 1.6">
              Seu plano {{ plan.currentPlanSlug }} continua ativo até o fim do período pago. Após isso, você retorna ao Vitrine e anúncios excedentes serão pausados automaticamente.
            </p>
            <div class="flex gap-2">
              <AppButton variant="ghost" @click="showCancelConfirm = false">Manter plano</AppButton>
              <AppButton variant="danger" :loading="cancelling" @click="cancelPlan">Confirmar cancelamento</AppButton>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 200ms ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
