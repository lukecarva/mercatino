<script setup>
import { ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const route = useRoute()

const email = ref('')
const password = ref('')
const loading = ref(false)
const errors = ref({})

async function submit() {
  loading.value = true
  errors.value = {}
  try {
    await auth.login({ email: email.value, password: password.value })
    const redirect = route.query.redirect || '/'
    router.push(redirect)
  } catch (err) {
    // Se o login salvou o token mas um efeito colateral (ex: WS) jogou erro,
    // o usuário já está autenticado — redireciona normalmente.
    if (auth.isAuthenticated) {
      router.push(route.query.redirect || '/')
    } else if (err.response?.status === 422) {
      errors.value = err.response.data.errors ?? {}
    } else {
      ui.toastError(err.response?.data?.message || 'Credenciais inválidas.')
    }
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="font-display text-3xl mb-2" style="color: var(--color-ink)">Entrar</h1>
    <p class="text-sm mb-8" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      Novo por aqui?
      <RouterLink :to="{ name: 'register' }" class="underline" style="color: var(--color-ink)">Criar conta</RouterLink>
    </p>

    <form class="flex flex-col gap-4" @submit.prevent="submit">
      <AppInput
        v-model="email"
        type="email"
        label="E-mail"
        placeholder="seu@email.com"
        :error="errors.email?.[0]"
        required
      />
      <AppInput
        v-model="password"
        type="password"
        label="Senha"
        placeholder="••••••••"
        :error="errors.password?.[0]"
        show-toggle
        required
      />
      <div class="flex justify-end">
        <RouterLink :to="{ name: 'forgot-password' }" class="text-xs hover:underline" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          Esqueci minha senha
        </RouterLink>
      </div>
      <AppButton type="submit" size="lg" class="w-full" :loading="loading">
        Entrar
      </AppButton>
    </form>
  </div>
</template>
