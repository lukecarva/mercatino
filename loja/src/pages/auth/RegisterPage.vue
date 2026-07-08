<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

const name = ref('')
const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const errors = ref({})

async function submit() {
  loading.value = true
  errors.value = {}
  try {
    await auth.register({
      name: name.value,
      email: email.value,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    router.push('/')
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors ?? {}
    } else {
      ui.toastError('Erro ao criar conta. Tente novamente.')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="font-display text-3xl mb-2" style="color: var(--color-ink)">Criar conta</h1>
    <p class="text-sm mb-8" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Já tem conta?
      <RouterLink :to="{ name: 'login' }" class="underline" style="color: var(--color-ink)">Entrar</RouterLink>
    </p>
    <form class="flex flex-col gap-4" @submit.prevent="submit">
      <AppInput v-model="name" label="Nome" placeholder="Seu nome" :error="errors.name?.[0]" required />
      <AppInput v-model="email" type="email" label="E-mail" placeholder="seu@email.com" :error="errors.email?.[0]" required />
      <AppInput v-model="password" type="password" label="Senha" placeholder="Mínimo 8 caracteres" :error="errors.password?.[0]" show-toggle required />
      <AppInput v-model="passwordConfirmation" type="password" label="Confirmar senha" placeholder="Repita a senha" show-toggle required />
      <AppButton type="submit" size="lg" class="w-full" :loading="loading">
        Criar conta
      </AppButton>
    </form>
  </div>
</template>
