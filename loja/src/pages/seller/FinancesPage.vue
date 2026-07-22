<script setup>
import { ref } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import BalanceCard from '@/components/seller/BalanceCard.vue'
import WithdrawForm from '@/components/seller/WithdrawForm.vue'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { formatCurrency, formatDate } from '@/lib/formatters'
import api from '@/lib/api'

const qc = useQueryClient()
const showWithdraw = ref(false)

const { data: balance, isLoading: loadingBalance } = useQuery({
  queryKey: ['seller-balance'],
  queryFn: () => api.get('/seller/balance').then(r => r.data.data).catch(() => null),
})

const { data: ledger, isLoading: loadingLedger } = useQuery({
  queryKey: ['seller-ledger'],
  queryFn: () => api.get('/seller/ledger').then(r => r.data.data).catch(() => null),
})

const { data: withdrawals } = useQuery({
  queryKey: ['seller-withdrawals'],
  queryFn: () => api.get('/seller/withdrawals').then(r => r.data.data).catch(() => null),
})

const ENTRY_LABELS = {
  sale:       { label: 'Venda',       color: 'var(--color-verified)' },
  commission: { label: 'Comissão',    color: 'var(--color-accent)'   },
  shipping:   { label: 'Frete',       color: 'var(--color-ink-muted)'},
  refund:     { label: 'Reembolso',   color: 'var(--color-accent)'   },
  withdrawal: { label: 'Saque',       color: 'var(--color-ink)'      },
  adjustment: { label: 'Ajuste',      color: 'var(--color-ink-muted)'},
}

const WITHDRAWAL_STATUS = {
  requested:  { label: 'Solicitado',   color: 'var(--color-ink-muted)' },
  processing: { label: 'Processando',  color: 'var(--color-ink-muted)' },
  paid:       { label: 'Pago',         color: 'var(--color-verified)'  },
  rejected:   { label: 'Recusado',     color: 'var(--color-accent)'    },
}

function onWithdrawSuccess() {
  qc.invalidateQueries({ queryKey: ['seller-balance'] })
  qc.invalidateQueries({ queryKey: ['seller-ledger'] })
  qc.invalidateQueries({ queryKey: ['seller-withdrawals'] })
}
</script>

<template>
  <div class="flex flex-col gap-8">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Financeiro</h1>

    <!-- Saldo -->
    <div class="max-w-md">
      <AppSkeleton v-if="loadingBalance" height="120px" />
      <BalanceCard
        v-else
        :available="balance?.available ?? 0"
        :pending="balance?.pending ?? 0"
        @withdraw="showWithdraw = true"
      />
    </div>

    <!-- Formulário de saque (inline) -->
    <Transition name="fade">
      <div v-if="showWithdraw" class="max-w-md border p-5" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
        <WithdrawForm
          :available="balance?.available ?? 0"
          @close="showWithdraw = false"
          @success="onWithdrawSuccess"
        />
      </div>
    </Transition>

    <!-- Saques recentes -->
    <div v-if="withdrawals?.length">
      <h2 class="font-display text-xl mb-4" style="color: var(--color-ink)">Saques recentes</h2>
      <div class="flex flex-col gap-2">
        <div
          v-for="w in withdrawals"
          :key="w.id"
          class="flex items-center justify-between p-3 border"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <div>
            <p class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">
              {{ formatCurrency(w.amount) }}
            </p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
              {{ formatDate(w.requested_at) }} · Pix {{ w.pix_key }}
            </p>
          </div>
          <span
            class="text-xs px-2 py-0.5"
            :style="`color: ${WITHDRAWAL_STATUS[w.status]?.color ?? 'var(--color-ink-muted)'}; font-family: var(--font-mono); border: 1px solid currentColor; border-radius: var(--radius)`"
          >
            {{ WITHDRAWAL_STATUS[w.status]?.label ?? w.status }}
          </span>
        </div>
      </div>
    </div>

    <!-- Extrato (ledger) -->
    <div>
      <h2 class="font-display text-xl mb-4" style="color: var(--color-ink)">Extrato</h2>

      <div v-if="loadingLedger" class="flex flex-col gap-2">
        <AppSkeleton v-for="i in 6" :key="i" height="52px" />
      </div>

      <div v-else-if="!ledger?.length" class="py-8 text-center">
        <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Nenhum lançamento ainda.</p>
      </div>

      <div v-else class="flex flex-col gap-1">
        <!-- Cabeçalho -->
        <div class="grid gap-4 px-3 py-1.5 text-xs font-semibold tracking-wider uppercase" style="grid-template-columns: 1fr 100px 120px 100px; color: var(--color-ink-muted); font-family: var(--font-ui)">
          <span>Descrição</span>
          <span>Tipo</span>
          <span>Data</span>
          <span class="text-right">Valor</span>
        </div>

        <div
          v-for="entry in ledger"
          :key="entry.id"
          class="grid gap-4 px-3 py-3 border items-center"
          style="grid-template-columns: 1fr 100px 120px 100px; border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <p class="text-sm truncate" style="color: var(--color-ink); font-family: var(--font-ui)">
            {{ entry.description }}
          </p>
          <span
            class="text-xs"
            :style="`color: ${ENTRY_LABELS[entry.type]?.color ?? 'var(--color-ink-muted)'}; font-family: var(--font-mono)`"
          >
            {{ ENTRY_LABELS[entry.type]?.label ?? entry.type }}
          </span>
          <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
            {{ formatDate(entry.created_at) }}
          </p>
          <p
            class="text-sm font-semibold text-right"
            :style="`color: ${entry.amount >= 0 ? 'var(--color-verified)' : 'var(--color-accent)'}; font-family: var(--font-display)`"
          >
            {{ entry.amount >= 0 ? '+' : '' }}{{ formatCurrency(entry.amount) }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 200ms ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
