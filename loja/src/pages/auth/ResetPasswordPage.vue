<script setup>
import { ref } from 'vue'
import { useRoute, useRouter, RouterLink } from 'vue-router'
import { useUiStore } from '@/stores/ui'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/api'

const route = useRoute()
const router = useRouter()
const ui = useUiStore()

const password = ref('')
const passwordConfirmation = ref('')
const loading = ref(false)
const errors = ref({})
const done = ref(false)

// Token vem da URL: /redefinir-senha?token=xxx&email=yyy
const token = route.query.token
const email = route.query.email

async function submit() {
  errors.value = {}
  if (!token || !email) {
    ui.toastError('Link inválido ou expirado. Solicite um novo.')
    return
  }
  if (password.value.length < 8) {
    errors.value.password = 'A senha deve ter no mínimo 8 caracteres'
    return
  }
  if (password.value !== passwordConfirmation.value) {
    errors.value.password_confirmation = 'As senhas não conferem'
    return
  }

  loading.value = true
  try {
    await api.post('/auth/reset-password', {
      token,
      email,
      password: password.value,
      password_confirmation: passwordConfirmation.value,
    })
    done.value = true
  } catch (err) {
    if (err.response?.status === 422) {
      errors.value = err.response.data.errors ?? {}
    } else {
      ui.toastError(err.response?.data?.message ?? 'Link inválido ou expirado.')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="font-display text-3xl mb-2" style="color: var(--color-ink)">Redefinir senha</h1>

    <!-- Sucesso -->
    <div v-if="done" class="py-8 text-center">
      <span class="text-4xl block mb-4">✓</span>
      <p class="text-base mb-6" style="color: var(--color-ink); font-family: var(--font-ui)">
        Senha redefinida com sucesso!
      </p>
      <RouterLink
        :to="{ name: 'login' }"
        class="inline-flex items-center px-5 py-3 text-sm font-medium hover:shadow-offset transition-all"
        style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
      >
        Entrar na conta →
      </RouterLink>
    </div>

    <!-- Link inválido -->
    <div v-else-if="!token || !email" class="py-8">
      <p class="text-sm mb-4" style="color: var(--color-accent); font-family: var(--font-ui)">
        Link inválido ou expirado.
      </p>
      <RouterLink :to="{ name: 'forgot-password' }" class="text-sm underline" style="color: var(--color-ink)">
        Solicitar novo link
      </RouterLink>
    </div>

    <!-- Formulário -->
    <form v-else class="flex flex-col gap-4 mt-8" @submit.prevent="submit">
      <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Definindo nova senha para <strong style="color: var(--color-ink)">{{ email }}</strong>
      </p>

      <AppInput
        v-model="password"
        type="password"
        label="Nova senha"
        placeholder="Mínimo 8 caracteres"
        :error="errors.password"
        required
      />
      <AppInput
        v-model="passwordConfirmation"
        type="password"
        label="Confirmar nova senha"
        placeholder="Repita a senha"
        :error="errors.password_confirmation"
        required
      />

      <AppButton type="submit" size="lg" class="w-full" :loading="loading">
        Redefinir senha
      </AppButton>
    </form>
  </div>
</template>
