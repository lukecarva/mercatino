<script setup>
import { ref, watch } from 'vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'

const props = defineProps({
  modelValue: { type: Object, default: () => ({}) },
  errors: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['update:modelValue'])

const form = ref({
  full_name: '',
  cpf: '',
  whatsapp: '',
  recipient: '',
  zipcode: '',
  street: '',
  number: '',
  complement: '',
  district: '',
  city: '',
  state: '',
  ...props.modelValue,
})

watch(form, (v) => emit('update:modelValue', { ...v }), { deep: true })

const lookingUpCep = ref(false)
const cepError = ref('')

async function lookupCep() {
  const cep = form.value.zipcode.replace(/\D/g, '')
  if (cep.length !== 8) return
  lookingUpCep.value = true
  cepError.value = ''
  try {
    const res = await fetch(`https://viacep.com.br/ws/${cep}/json/`)
    const data = await res.json()
    if (data.erro) {
      cepError.value = 'CEP não encontrado'
      return
    }
    form.value.street   = data.logradouro ?? ''
    form.value.district = data.bairro ?? ''
    form.value.city     = data.localidade ?? ''
    form.value.state    = data.uf ?? ''
  } catch {
    cepError.value = 'Não foi possível buscar o CEP'
  } finally {
    lookingUpCep.value = false
  }
}

function formatCep(e) {
  let v = e.target.value.replace(/\D/g, '').slice(0, 8)
  if (v.length > 5) v = v.slice(0, 5) + '-' + v.slice(5)
  form.value.zipcode = v
  if (v.replace('-', '').length === 8) lookupCep()
}

function formatCpf(e) {
  let v = e.target.value.replace(/\D/g, '').slice(0, 11)
  if (v.length > 9) v = v.slice(0, 3) + '.' + v.slice(3, 6) + '.' + v.slice(6, 9) + '-' + v.slice(9)
  else if (v.length > 6) v = v.slice(0, 3) + '.' + v.slice(3, 6) + '.' + v.slice(6)
  else if (v.length > 3) v = v.slice(0, 3) + '.' + v.slice(3)
  form.value.cpf = v
}

function formatWhatsapp(e) {
  let v = e.target.value.replace(/\D/g, '').slice(0, 11)
  if (v.length > 10) v = '(' + v.slice(0, 2) + ') ' + v.slice(2, 7) + '-' + v.slice(7)
  else if (v.length > 6) v = '(' + v.slice(0, 2) + ') ' + v.slice(2, 6) + '-' + v.slice(6)
  else if (v.length > 2) v = '(' + v.slice(0, 2) + ') ' + v.slice(2)
  form.value.whatsapp = v
}
</script>

<template>
  <div class="flex flex-col gap-4">
    <!-- Dados pessoais -->
    <AppInput
      v-model="form.full_name"
      label="Nome completo"
      placeholder="Seu nome completo"
      :error="errors.full_name"
      required
    />

    <div class="flex gap-3">
      <div class="flex-1">
        <AppInput
          :model-value="form.cpf"
          label="CPF"
          placeholder="000.000.000-00"
          :error="errors.cpf"
          required
          @input="formatCpf"
        />
      </div>
      <div class="flex-1">
        <AppInput
          :model-value="form.whatsapp"
          label="WhatsApp"
          placeholder="(11) 99999-9999"
          :error="errors.whatsapp"
          required
          @input="formatWhatsapp"
        />
      </div>
    </div>

    <!-- Endereço -->
    <AppInput
      v-model="form.recipient"
      label="Nome do destinatário"
      placeholder="Quem vai receber"
      :error="errors.recipient"
      required
    />

    <div class="flex gap-3 items-end">
      <div class="flex-1">
        <AppInput
          :model-value="form.zipcode"
          label="CEP"
          placeholder="00000-000"
          :error="errors.zipcode || cepError"
          required
          @input="formatCep"
        />
        <a
          href="https://buscacepinter.correios.com.br/app/endereco/index.php"
          target="_blank"
          rel="noopener noreferrer"
          class="text-xs mt-1 inline-block hover:underline"
          style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        >
          Não sei meu CEP
        </a>
      </div>
      <AppButton
        variant="secondary"
        size="sm"
        type="button"
        :loading="lookingUpCep"
        style="margin-bottom: 22px"
        @click="lookupCep"
      >
        Buscar
      </AppButton>
    </div>

    <div class="flex gap-3">
      <div class="flex-1">
        <AppInput v-model="form.street" label="Rua / Avenida" placeholder="Logradouro" :error="errors.street" required />
      </div>
      <div class="w-24">
        <AppInput v-model="form.number" label="Número" placeholder="123" :error="errors.number" required />
      </div>
    </div>

    <AppInput v-model="form.complement" label="Complemento" placeholder="Apto, bloco, casa..." :error="errors.complement" />

    <AppInput v-model="form.district" label="Bairro" placeholder="Bairro" :error="errors.district" required />

    <div class="flex gap-3">
      <div class="flex-1">
        <AppInput v-model="form.city" label="Cidade" placeholder="Cidade" :error="errors.city" required />
      </div>
      <div class="w-20">
        <AppInput v-model="form.state" label="UF" placeholder="SP" :error="errors.state" required />
      </div>
    </div>
  </div>
</template>
