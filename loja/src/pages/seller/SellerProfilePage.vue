<script setup>
import { ref, reactive, watch } from 'vue'
import { useQuery, useMutation, useQueryClient } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import { useAuthStore } from '@/stores/auth'
import api from '@/lib/api'

const qc        = useQueryClient()
const authStore = useAuthStore()

// ── fetch current profile ──────────────────────────────────────────────────
const { data: profile, isLoading } = useQuery({
  queryKey: ['seller-profile'],
  queryFn:  () => api.get('/seller/profile').then(r => r.data.data),
})

// ── form state ────────────────────────────────────────────────────────────
const form = reactive({
  store_name: '',
  bio:        '',
})
const logoFile   = ref(null)
const bannerFile = ref(null)
const logoPreview   = ref(null)
const bannerPreview = ref(null)
const removeLogo   = ref(false)
const removeBanner = ref(false)
const saved        = ref(false)
const error        = ref('')

watch(profile, (p) => {
  if (!p) return
  form.store_name = p.store_name ?? ''
  form.bio        = p.bio ?? ''
  logoPreview.value   = p.logo   ?? null
  bannerPreview.value = p.banner ?? null
}, { immediate: true })

// ── image pickers ─────────────────────────────────────────────────────────
function pickLogo(e) {
  const f = e.target.files?.[0]
  if (!f) return
  logoFile.value     = f
  logoPreview.value  = URL.createObjectURL(f)
  removeLogo.value   = false
}
function pickBanner(e) {
  const f = e.target.files?.[0]
  if (!f) return
  bannerFile.value    = f
  bannerPreview.value = URL.createObjectURL(f)
  removeBanner.value  = false
}
function clearLogo() {
  logoFile.value    = null
  logoPreview.value = null
  removeLogo.value  = true
}
function clearBanner() {
  bannerFile.value    = null
  bannerPreview.value = null
  removeBanner.value  = true
}

// ── save ──────────────────────────────────────────────────────────────────
const { mutate: save, isPending: saving } = useMutation({
  mutationFn: () => {
    const fd = new FormData()
    fd.append('store_name', form.store_name)
    fd.append('bio',        form.bio ?? '')
    if (logoFile.value)          fd.append('logo',   logoFile.value)
    if (removeLogo.value)        fd.append('remove_logo',   '1')
    if (bannerFile.value)        fd.append('banner', bannerFile.value)
    if (removeBanner.value)      fd.append('remove_banner', '1')
    return api.patch('/seller/profile', fd, { headers: { 'Content-Type': 'multipart/form-data' } })
  },
  onSuccess: (res) => {
    qc.setQueryData(['seller-profile'], res.data.data)
    // Propagate store_name/slug to auth store so SellerLayout header and
    // dashboard "Ver meu perfil" link reflect the change immediately.
    authStore.updateUser({
      seller_profile: {
        ...(authStore.user?.seller_profile ?? {}),
        store_name: res.data.data.store_name,
        slug:       res.data.data.slug,
        logo:       res.data.data.logo,
        banner:     res.data.data.banner,
      },
    })
    logoFile.value   = null
    bannerFile.value = null
    error.value      = ''
    saved.value      = true
    setTimeout(() => { saved.value = false }, 3000)
  },
  onError: (err) => {
    const msg = err?.response?.data?.message
      ?? err?.response?.data?.errors
        ? Object.values(err.response.data.errors).flat().join(' ')
        : 'Erro ao salvar perfil.'
    error.value = msg
  },
})
</script>

<template>
  <div class="flex flex-col gap-8 max-w-2xl">
    <h1 class="font-display text-3xl" style="color: var(--color-ink)">Personalizar perfil</h1>

    <template v-if="isLoading">
      <AppSkeleton height="200px" />
      <AppSkeleton height="48px" width="60%" />
      <AppSkeleton height="120px" />
    </template>

    <template v-else>
      <!-- Banner -->
      <div>
        <p class="text-sm font-semibold mb-2" style="font-family: var(--font-ui); color: var(--color-ink)">
          Capa da loja
        </p>
        <div
          class="relative w-full h-40 flex items-center justify-center overflow-hidden"
          style="border: 1px solid var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper)"
        >
          <img
            v-if="bannerPreview"
            :src="bannerPreview"
            class="absolute inset-0 w-full h-full object-cover"
            alt="Capa"
          />
          <div v-else class="flex flex-col items-center gap-1 text-center" style="color: var(--color-ink-muted)">
            <span class="text-2xl">⊕</span>
            <span class="text-xs" style="font-family: var(--font-ui)">Adicionar capa (1440 × 400 px recomendado)</span>
          </div>

          <!-- overlay actions -->
          <div class="absolute top-2 right-2 flex gap-1.5 z-10">
            <label
              class="cursor-pointer px-2 py-1 text-xs shadow"
              style="background-color: var(--color-surface); color: var(--color-ink); border-radius: var(--radius); font-family: var(--font-ui); border: 1px solid var(--color-hairline)"
            >
              {{ bannerPreview ? 'Trocar' : 'Enviar' }}
              <input type="file" accept="image/*" class="sr-only" @change="pickBanner" />
            </label>
            <button
              v-if="bannerPreview"
              class="px-2 py-1 text-xs shadow"
              style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
              @click="clearBanner"
            >Remover</button>
          </div>
        </div>
        <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          JPG ou PNG, máx 4 MB.
        </p>
      </div>

      <!-- Logo + nome -->
      <div class="flex items-start gap-4">
        <!-- Logo -->
        <div class="shrink-0">
          <p class="text-sm font-semibold mb-2" style="font-family: var(--font-ui); color: var(--color-ink)">
            Logo
          </p>
          <div
            class="relative w-24 h-24 flex items-center justify-center overflow-hidden"
            style="border: 1px solid var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper)"
          >
            <img
              v-if="logoPreview"
              :src="logoPreview"
              class="w-full h-full object-cover"
              alt="Logo"
            />
            <span v-else class="text-3xl" style="color: var(--color-ink-muted)">⊕</span>

            <!-- overlay -->
            <div class="absolute inset-0 flex flex-col items-center justify-end pb-1 gap-0.5 opacity-0 hover:opacity-100 transition-opacity" style="background: rgba(22,19,15,0.45)">
              <label class="cursor-pointer text-[10px] px-1.5 py-0.5" style="background: var(--color-surface); border-radius: var(--radius); font-family: var(--font-ui)">
                Trocar
                <input type="file" accept="image/*" class="sr-only" @change="pickLogo" />
              </label>
              <button
                v-if="logoPreview"
                class="text-[10px] px-1.5 py-0.5"
                style="background: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
                @click="clearLogo"
              >Remover</button>
            </div>
          </div>
          <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            200 × 200 px, máx 2 MB.
          </p>
        </div>

        <!-- Nome da loja -->
        <div class="flex-1">
          <label
            class="block text-sm font-semibold mb-1"
            style="font-family: var(--font-ui); color: var(--color-ink)"
          >
            Nome da loja
          </label>
          <input
            v-model="form.store_name"
            type="text"
            maxlength="100"
            class="w-full px-3 py-2 text-sm outline-none focus:ring-1"
            style="border: 1px solid var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink); background: var(--color-surface); --tw-ring-color: var(--color-accent)"
            placeholder="Nome da sua loja"
          />
          <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Alterar o nome atualiza automaticamente o link da sua loja.
          </p>
        </div>
      </div>

      <!-- Bio -->
      <div>
        <label
          class="block text-sm font-semibold mb-1"
          style="font-family: var(--font-ui); color: var(--color-ink)"
        >
          Descrição da loja
        </label>
        <textarea
          v-model="form.bio"
          rows="5"
          maxlength="2000"
          class="w-full px-3 py-2 text-sm outline-none focus:ring-1 resize-none"
          style="border: 1px solid var(--color-hairline); border-radius: var(--radius); font-family: var(--font-ui); color: var(--color-ink); background: var(--color-surface); --tw-ring-color: var(--color-accent)"
          placeholder="Conte um pouco sobre sua loja, seu estilo, o que você vende…"
        />
        <p class="text-xs mt-0.5 text-right" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          {{ form.bio.length }}/2000
        </p>
      </div>

      <!-- URL da loja (read-only preview) -->
      <div>
        <p class="text-sm font-semibold mb-1" style="font-family: var(--font-ui); color: var(--color-ink)">
          Link da loja
        </p>
        <p
          class="px-3 py-2 text-sm"
          style="border: 1px solid var(--color-hairline); border-radius: var(--radius); background: var(--color-paper); font-family: var(--font-mono); color: var(--color-ink-muted)"
        >
          /loja/<strong style="color: var(--color-ink)">{{ profile?.slug ?? '…' }}</strong>
        </p>
        <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          Gerado automaticamente a partir do nome da loja.
        </p>
      </div>

      <!-- Feedback -->
      <p
        v-if="error"
        class="text-sm px-3 py-2"
        style="border-radius: var(--radius); background: #fef2f0; color: var(--color-accent); font-family: var(--font-ui)"
      >{{ error }}</p>
      <p
        v-if="saved"
        class="text-sm px-3 py-2"
        style="border-radius: var(--radius); background: #f0faf4; color: var(--color-verified); font-family: var(--font-ui)"
      >✓ Perfil atualizado com sucesso!</p>

      <!-- Save -->
      <div class="flex gap-3">
        <button
          class="px-6 py-2.5 text-sm font-medium transition-all hover:shadow-offset disabled:opacity-50"
          style="background-color: var(--color-accent); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-ui)"
          :disabled="saving"
          @click="save()"
        >
          {{ saving ? 'Salvando…' : 'Salvar alterações' }}
        </button>
      </div>
    </template>
  </div>
</template>
