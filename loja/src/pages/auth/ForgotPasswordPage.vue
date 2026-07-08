<script setup>
import { ref } from 'vue'
import { useUiStore } from '@/stores/ui'
import AppInput from '@/components/ui/AppInput.vue'
import AppButton from '@/components/ui/AppButton.vue'
import api from '@/lib/api'

const ui = useUiStore()
const email = ref('')
const loading = ref(false)
const sent = ref(false)

async function submit() {
  loading.value = true
  try {
    await api.post('/auth/forgot-password', { email: email.value })
    sent.value = true
  } catch {
    ui.toastError('Não foi possível enviar o e-mail. Verifique o endereço.')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div>
    <h1 class="font-display text-3xl mb-2" style="color: var(--color-ink)">Recuperar senha</h1>
    <div v-if="sent" class="py-8 text-center">
      <p class="text-sm" style="color: var(--color-verified); font-family: var(--font-ui)">
        ✓ E-mail enviado. Verifique sua caixa de entrada.
      </p>
    </div>
    <form v-else class="flex flex-col gap-4 mt-8" @submit.prevent="submit">
      <AppInput v-model="email" type="email" label="E-mail" placeholder="seu@email.com" required />
      <AppButton type="submit" size="lg" class="w-full" :loading="loading">
        Enviar instruções
      </AppButton>
    </form>
  </div>
</template>
