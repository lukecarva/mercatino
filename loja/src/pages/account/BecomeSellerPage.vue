<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import api from '@/lib/api'

const router = useRouter()
const auth   = useAuthStore()
const ui     = useUiStore()

// If already a seller, send straight to dashboard
if (auth.isSeller) {
  router.replace({ name: 'seller-dashboard' })
}

// ── Steps: 'info' → 'form' → 'done' ──
const step = ref('info')

const form = ref({
  store_name:     '',
  document:       '',
  bio:            '',
  accepted_terms: false,
})
const errors  = ref({})
const saving  = ref(false)

function formatDocument(e) {
  let v = e.target.value.replace(/\D/g, '').slice(0, 14)
  if (v.length <= 11) {
    // CPF: 000.000.000-00
    v = v.replace(/(\d{3})(\d)/, '$1.$2')
         .replace(/(\d{3})(\d)/, '$1.$2')
         .replace(/(\d{3})(\d{1,2})$/, '$1-$2')
  } else {
    // CNPJ: 00.000.000/0000-00
    v = v.replace(/(\d{2})(\d)/, '$1.$2')
         .replace(/(\d{3})(\d)/, '$1.$2')
         .replace(/(\d{3})(\d)/, '$1/$2')
         .replace(/(\d{4})(\d{1,2})$/, '$1-$2')
  }
  form.value.document = v
}

const canSubmit = computed(() =>
  form.value.store_name.trim().length >= 2 &&
  form.value.document.replace(/\D/g, '').length >= 11 &&
  form.value.accepted_terms
)

async function submit() {
  if (!canSubmit.value || saving.value) return
  saving.value = true
  errors.value = {}
  try {
    await api.post('/seller/onboarding', {
      store_name:     form.value.store_name.trim(),
      document:       form.value.document,
      bio:            form.value.bio.trim() || undefined,
      accepted_terms: true,
    })
    // Update local user state so isSeller becomes true immediately
    auth.updateUser({ is_seller: true })
    step.value = 'done'
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors ?? {}
    } else {
      ui.toastError(err.response?.data?.message ?? 'Erro ao criar perfil de vendedor.')
    }
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="max-w-xl">

    <!-- ── Step: Info / apresentação ── -->
    <template v-if="step === 'info'">
      <h1 class="font-display text-3xl mb-2" style="color: var(--color-ink)">Venda no Marketplace</h1>
      <p class="text-sm mb-8" style="color: var(--color-ink-muted); font-family: var(--font-ui); line-height: 1.7">
        Transforme peças que você não usa mais em dinheiro — ou gerencie um acervo inteiro de moda original autenticada.
        Sua loja estará disponível para compradores de todo o Brasil.
      </p>

      <!-- Benefícios -->
      <div class="flex flex-col gap-3 mb-8">
        <div
          v-for="b in [
            { icon: '🏷️', title: 'Plano gratuito para começar', desc: 'Vitrine com até 10 peças, sem mensalidade.' },
            { icon: '✓', title: 'Autenticidade valorizada', desc: 'Peças autenticadas recebem destaque e mais visibilidade.' },
            { icon: '💳', title: 'Pagamento seguro e protegido', desc: 'Receba na conta em até 2 dias úteis após confirmação da entrega.' },
            { icon: '📦', title: 'Logística integrada', desc: 'Calculamos o frete automaticamente com os melhores transportadores.' },
          ]"
          :key="b.title"
          class="flex gap-3 p-4"
          style="border: 1px solid var(--color-hairline); border-radius: var(--radius); background: var(--color-surface)"
        >
          <span style="font-size: 20px; line-height: 1; flex-shrink: 0; margin-top: 1px">{{ b.icon }}</span>
          <div>
            <p class="text-sm font-semibold mb-0.5" style="color: var(--color-ink); font-family: var(--font-ui)">{{ b.title }}</p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ b.desc }}</p>
          </div>
        </div>
      </div>

      <AppButton variant="primary" size="lg" @click="step = 'form'">
        Criar minha loja →
      </AppButton>
    </template>

    <!-- ── Step: Formulário de cadastro ── -->
    <template v-else-if="step === 'form'">
      <button
        class="flex items-center gap-1.5 text-xs mb-6 hover:underline"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="step = 'info'"
      >
        ← Voltar
      </button>

      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Dados da sua loja</h2>

      <div class="flex flex-col gap-4 mb-6">
        <AppInput
          v-model="form.store_name"
          label="Nome da loja"
          placeholder="Ex: Atelier Moda"
          :error="errors.store_name?.[0]"
          required
        />

        <div>
          <AppInput
            :model-value="form.document"
            label="CPF ou CNPJ"
            placeholder="000.000.000-00"
            :error="errors.document?.[0]"
            required
            @input="formatDocument"
          />
          <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Usado apenas para fins fiscais e de verificação de identidade.
          </p>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1" style="color: var(--color-ink); font-family: var(--font-ui)">
            Descrição da loja <span style="color: var(--color-ink-muted); font-weight: 400">(opcional)</span>
          </label>
          <textarea
            v-model="form.bio"
            rows="3"
            placeholder="Conte um pouco sobre o que você vende, seu estilo de curadoria..."
            class="w-full text-sm resize-none"
            style="
              padding: 10px 12px;
              border: 1px solid var(--color-hairline);
              border-radius: var(--radius);
              font-family: var(--font-ui);
              color: var(--color-ink);
              background: var(--color-paper);
              outline: none;
              transition: border-color 150ms;
            "
            @focus="$event.target.style.borderColor = 'var(--color-ink)'"
            @blur="$event.target.style.borderColor = 'var(--color-hairline)'"
          />
        </div>
      </div>

      <!-- Termos -->
      <div
        class="p-4 mb-6"
        style="border: 1px solid var(--color-hairline); border-radius: var(--radius); background: var(--color-surface)"
      >
        <p class="text-xs leading-relaxed mb-3" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          Ao criar sua loja você concorda com os <strong style="color: var(--color-ink)">Termos de Uso para Vendedores</strong>,
          a <strong style="color: var(--color-ink)">Política de Autenticidade</strong> e a
          <strong style="color: var(--color-ink)">Política de Comissões</strong> do Marketplace.
          Resumo: você é responsável pela autenticidade e condição das peças anunciadas;
          em caso de divergência, podemos suspender o anúncio ou a conta.
        </p>
        <label class="flex items-start gap-2.5 cursor-pointer">
          <input
            v-model="form.accepted_terms"
            type="checkbox"
            class="mt-0.5 flex-shrink-0"
            style="accent-color: var(--color-ink); width: 15px; height: 15px"
          />
          <span class="text-sm" style="color: var(--color-ink); font-family: var(--font-ui)">
            Li e aceito os termos e políticas acima
          </span>
        </label>
      </div>

      <div class="flex gap-3">
        <AppButton variant="ghost" @click="step = 'info'">Cancelar</AppButton>
        <AppButton
          variant="primary"
          :loading="saving"
          :disabled="!canSubmit"
          @click="submit"
        >
          Criar loja
        </AppButton>
      </div>
    </template>

    <!-- ── Step: Sucesso ── -->
    <template v-else-if="step === 'done'">
      <div class="py-8 text-center">
        <p style="font-size: 48px; line-height: 1; margin-bottom: 20px">🎉</p>
        <h2 class="font-display text-3xl mb-3" style="color: var(--color-ink)">Loja criada!</h2>
        <p class="text-sm mb-8" style="color: var(--color-ink-muted); font-family: var(--font-ui); line-height: 1.7; max-width: 380px; margin-left: auto; margin-right: auto">
          Sua loja <strong style="color: var(--color-ink)">{{ form.store_name }}</strong> está ativa no plano gratuito.
          Agora você já pode publicar suas primeiras peças.
        </p>
        <div class="flex gap-3 justify-center">
          <AppButton variant="secondary" @click="router.push({ name: 'account-profile' })">
            Ver meu perfil
          </AppButton>
          <AppButton variant="primary" @click="router.push({ name: 'seller-dashboard' })">
            Ir para o painel →
          </AppButton>
        </div>
      </div>
    </template>

  </div>
</template>
