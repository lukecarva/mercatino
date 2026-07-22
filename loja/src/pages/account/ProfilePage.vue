<script setup>
import { ref, watch } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/api'

const auth = useAuthStore()
const ui   = useUiStore()

const form = ref({
  name:  auth.user?.name  ?? '',
  email: auth.user?.email ?? '',
  phone: auth.user?.phone ?? '',
})
const passwordForm = ref({ current: '', password: '', password_confirmation: '' })
const saving = ref(false)
const savingPw = ref(false)
const errors = ref({})
const pwErrors = ref({})

async function saveProfile() {
  errors.value = {}
  saving.value = true
  try {
    const { data } = await api.put('/me', form.value)
    auth.updateUser(data.data)
    ui.toastSuccess('Perfil atualizado!')
  } catch (err) {
    if (err.response?.status === 422) errors.value = err.response.data.errors ?? {}
    else ui.toastError('Erro ao salvar perfil.')
  } finally {
    saving.value = false
  }
}

async function savePassword() {
  pwErrors.value = {}
  if (passwordForm.value.password !== passwordForm.value.password_confirmation) {
    pwErrors.value.password_confirmation = 'As senhas não conferem'
    return
  }
  savingPw.value = true
  try {
    await api.put('/me/password', passwordForm.value)
    ui.toastSuccess('Senha alterada!')
    passwordForm.value = { current: '', password: '', password_confirmation: '' }
  } catch (err) {
    if (err.response?.status === 422) pwErrors.value = err.response.data.errors ?? {}
    else ui.toastError('Erro ao alterar senha.')
  } finally {
    savingPw.value = false
  }
}
</script>

<template>
  <div class="flex flex-col gap-10 max-w-lg">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Perfil</h1>

    <!-- Dados pessoais -->
    <section>
      <h2 class="font-display text-xl mb-5" style="color: var(--color-ink)">Dados pessoais</h2>
      <form class="flex flex-col gap-4" @submit.prevent="saveProfile">
        <AppInput v-model="form.name"  label="Nome completo" :error="errors.name?.[0]"  required />
        <AppInput v-model="form.email" label="E-mail" type="email" :error="errors.email?.[0]" required />
        <AppInput v-model="form.phone" label="Telefone" placeholder="(11) 99999-9999" :error="errors.phone?.[0]" />
        <AppButton type="submit" variant="primary" :loading="saving" class="self-start">
          Salvar alterações
        </AppButton>
      </form>
    </section>

    <div class="hairline-t" />

    <!-- Alterar senha -->
    <section>
      <h2 class="font-display text-xl mb-5" style="color: var(--color-ink)">Alterar senha</h2>
      <form class="flex flex-col gap-4" @submit.prevent="savePassword">
        <AppInput v-model="passwordForm.current" type="password" label="Senha atual" :error="pwErrors.current?.[0]" required />
        <AppInput v-model="passwordForm.password" type="password" label="Nova senha" placeholder="Mínimo 8 caracteres" :error="pwErrors.password?.[0]" required />
        <AppInput v-model="passwordForm.password_confirmation" type="password" label="Confirmar nova senha" :error="pwErrors.password_confirmation" required />
        <AppButton type="submit" variant="secondary" :loading="savingPw" class="self-start">
          Alterar senha
        </AppButton>
      </form>
    </section>
  </div>
</template>
