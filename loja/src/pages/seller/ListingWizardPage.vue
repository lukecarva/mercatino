<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import PlanUpgradePrompt from '@/components/seller/PlanUpgradePrompt.vue'
import { usePlanStore } from '@/stores/plan'
import { useUiStore } from '@/stores/ui'
import api from '@/lib/api'

const route  = useRoute()
const router = useRouter()
const plan   = usePlanStore()
const ui     = useUiStore()

const isEdit     = computed(() => !!route.params.id)
const productId  = ref(route.params.id ?? null)
const step       = ref(1)
const saving     = ref(false)
const submitting = ref(false)

const STEPS = [
  { n: 1, label: 'Fotos' },
  { n: 2, label: 'Descrição' },
  { n: 3, label: 'Detalhes' },
  { n: 4, label: 'Preço' },
  { n: 5, label: 'Comprovação' },
  { n: 6, label: 'Revisão' },
]

const CONDITIONS = [
  { value: 'new_tag',   label: 'Novo com etiqueta' },
  { value: 'new',       label: 'Novo sem etiqueta' },
  { value: 'like_new',  label: 'Como novo (Cond. A)' },
  { value: 'very_good', label: 'Muito bom (Cond. B)' },
  { value: 'good',      label: 'Bom (Cond. C)' },
  { value: 'fair',      label: 'Razoável (Cond. D)' },
]

const PROOF_TYPES = [
  { type: 'invoice',      label: 'Nota Fiscal / Recibo',  hint: 'Foto da nota fiscal ou recibo de compra',   hasImage: true  },
  { type: 'serial_code',  label: 'Código de Série',        hint: 'Número de série ou código de autenticidade', hasImage: false },
  { type: 'hang_tag',     label: 'Etiqueta / Hang Tag',    hint: 'Foto da etiqueta original da peça',         hasImage: true  },
  { type: 'original_box', label: 'Embalagem / Dustbag',    hint: 'Foto da caixa ou saquinho original',        hasImage: true  },
]

const COLORS = [
  { value: 'Preto',         hex: '#1a1a1a' },
  { value: 'Branco',        hex: '#f8f8f8' },
  { value: 'Off-white',     hex: '#ede8dc' },
  { value: 'Cinza claro',   hex: '#d1d5db' },
  { value: 'Cinza',         hex: '#6b7280' },
  { value: 'Carvão',        hex: '#374151' },
  { value: 'Bege',          hex: '#d9c4a7' },
  { value: 'Caramelo',      hex: '#c0822e' },
  { value: 'Camel',         hex: '#c19a6b' },
  { value: 'Marrom',        hex: '#795548' },
  { value: 'Chocolate',     hex: '#3e2723' },
  { value: 'Azul marinho',  hex: '#0d253f' },
  { value: 'Azul royal',    hex: '#1565c0' },
  { value: 'Azul',          hex: '#2196f3' },
  { value: 'Azul claro',    hex: '#90caf9' },
  { value: 'Denim',         hex: '#5b7fa6' },
  { value: 'Verde militar', hex: '#4a5240' },
  { value: 'Verde escuro',  hex: '#1b5e20' },
  { value: 'Verde',         hex: '#388e3c' },
  { value: 'Verde menta',   hex: '#a5d6a7' },
  { value: 'Sálvia',        hex: '#87a878' },
  { value: 'Vermelho',      hex: '#d32f2f' },
  { value: 'Bordô',         hex: '#880e4f' },
  { value: 'Vinho',         hex: '#6a1b4d' },
  { value: 'Terracota',     hex: '#bf5432' },
  { value: 'Coral',         hex: '#ff7043' },
  { value: 'Laranja',       hex: '#ef6c00' },
  { value: 'Salmão',        hex: '#fa8072' },
  { value: 'Rosa claro',    hex: '#f8bbd0' },
  { value: 'Rosa',          hex: '#e91e63' },
  { value: 'Rosa choque',   hex: '#c2185b' },
  { value: 'Lilás',         hex: '#ce93d8' },
  { value: 'Roxo',          hex: '#7b1fa2' },
  { value: 'Lavanda',       hex: '#b39ddb' },
  { value: 'Amarelo',       hex: '#fdd835' },
  { value: 'Mostarda',      hex: '#f9a825' },
  { value: 'Dourado',       hex: '#d4a017' },
  { value: 'Prata',         hex: '#9e9e9e' },
  { value: 'Bronze',        hex: '#b08d57' },
  { value: 'Estampado',     hex: null },
  { value: 'Xadrez',        hex: null },
  { value: 'Listrado',      hex: null },
  { value: 'Floral',        hex: null },
  { value: 'Animal print',  hex: null },
  { value: 'Camuflado',     hex: null },
  { value: 'Tie-dye',       hex: null },
]

// ── Draft ──────────────────────────────────────────────────────────────────
const draft = ref({
  images: [],          // [{ url, path }]
  brand_id: '',
  category_id: '',
  title: '',
  description: '',
  condition: '',
  size: '',
  size_custom: '',     // used when size === 'Outro'
  color: '',
  material: '',
  measurements: {},    // { largura: '', altura: '', ... }
  price: '',
  original_price: '',
  accepts_offer: false,
})

// One proof record per type
const proofs = ref(
  PROOF_TYPES.map(pt => ({
    type:     pt.type,
    enabled:  false,
    notes:    '',
    file:     null,    // File object
    imageUrl: null,    // local preview URL
  }))
)

// ── Remote data ────────────────────────────────────────────────────────────
const { data: categories } = useQuery({
  queryKey: ['categories'],
  queryFn: () => api.get('/categories').then(r => r.data),
})
const { data: brands } = useQuery({
  queryKey: ['brands'],
  queryFn: () => api.get('/brands').then(r => r.data),
})

// Flatten category tree for <select>
const flatCategories = computed(() => {
  const result = []
  for (const c of (categories.value ?? [])) {
    if (c.children?.length) {
      for (const child of c.children) {
        result.push({ id: child.id, name: `${c.name} › ${child.name}` })
      }
    } else {
      result.push({ id: c.id, name: c.name })
    }
  }
  return result
})

// ── Category-aware size and measurement logic ──────────────────────────────
const selectedCategory = computed(() =>
  flatCategories.value.find(c => String(c.id) === String(draft.value.category_id))
)

const categoryType = computed(() => {
  const name = (selectedCategory.value?.name ?? '').toLowerCase()
  if (/bolsa|bag|carteira|mochila|clutch|tote|pochete/.test(name)) return 'bag'
  if (/sapato|calçado|tênis|sandália|bota|boot|scarpin|tamanco/.test(name)) return 'shoes'
  return 'clothing'
})

const sizePresets = computed(() => {
  switch (categoryType.value) {
    case 'bag':
      return ['Único', 'Nano', 'Mini', 'Pequena', 'Média', 'Grande', 'Outro']
    case 'shoes':
      return ['33','34','35','36','37','38','39','40','41','42','43','44','45','46','Outro']
    default:
      return ['XPP','PP','P','M','G','GG','EGG','XGG','34','36','38','40','42','44','46','48','50','52','Outro']
  }
})

const measurementFields = computed(() => {
  switch (categoryType.value) {
    case 'bag': return [
      { key: 'largura',      label: 'Largura',             unit: 'cm' },
      { key: 'altura',       label: 'Altura',              unit: 'cm' },
      { key: 'profundidade', label: 'Profundidade',        unit: 'cm' },
      { key: 'alca',         label: 'Comprimento da alça', unit: 'cm' },
    ]
    case 'shoes': return [
      { key: 'comprimento',  label: 'Comprimento interno', unit: 'cm' },
    ]
    default: return [
      { key: 'comprimento',  label: 'Comprimento',         unit: 'cm' },
      { key: 'largura',      label: 'Largura / Busto',     unit: 'cm' },
      { key: 'ombro',        label: 'Largura ombros',      unit: 'cm' },
    ]
  }
})

// Reset size when category changes
watch(categoryType, () => {
  draft.value.size        = ''
  draft.value.size_custom = ''
  draft.value.measurements = {}
})

const effectiveSize = computed(() =>
  draft.value.size === 'Outro' ? draft.value.size_custom : draft.value.size
)

// ── Load existing product (edit mode) ──────────────────────────────────────
onMounted(async () => {
  if (isEdit.value) {
    try {
      const { data } = await api.get(`/seller/products/${route.params.id}`)
      const p = data.data ?? data
      draft.value.brand_id      = p.brand_id ?? ''
      draft.value.category_id   = p.category_id ?? ''
      draft.value.title         = p.title ?? ''
      draft.value.description   = p.description ?? ''
      draft.value.condition     = p.condition ?? ''
      draft.value.size          = p.size ?? ''
      draft.value.color         = p.color ?? ''
      draft.value.material      = p.material ?? ''
      draft.value.measurements  = p.measurements ?? {}
      draft.value.price         = p.price_cents ? (p.price_cents / 100).toFixed(2) : ''
      draft.value.original_price = p.compare_at_price_cents ? (p.compare_at_price_cents / 100).toFixed(2) : ''
      draft.value.accepts_offer = !!p.accepts_offer
      // Load existing images
      if (p.images?.length) {
        draft.value.images = p.images.map(img => ({ url: img.url, path: img.path }))
      }
      productId.value = p.id
    } catch {
      ui.toastError('Não foi possível carregar o anúncio.')
    }
  }
})

// ── Image upload ───────────────────────────────────────────────────────────
const uploadingImages = ref(false)

async function handleImageUpload(e) {
  const files = Array.from(e.target.files ?? [])
  if (!files.length) return
  const remaining = 10 - draft.value.images.length
  const toUpload  = files.slice(0, remaining)
  uploadingImages.value = true
  try {
    const form = new FormData()
    toUpload.forEach(f => form.append('images[]', f))
    const { data } = await api.post('/seller/products/temp-images', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    draft.value.images.push(...(data.data ?? []))
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao enviar imagens.')
  } finally {
    uploadingImages.value = false
    e.target.value = ''
  }
}

function removeImage(i) { draft.value.images.splice(i, 1) }

function moveImage(from, to) {
  const [img] = draft.value.images.splice(from, 1)
  draft.value.images.splice(to, 0, img)
}

// ── Proof image preview ────────────────────────────────────────────────────
function handleProofImage(proof, e) {
  const file = e.target.files?.[0]
  if (!file) return
  proof.file     = file
  proof.imageUrl = URL.createObjectURL(file)
}

// ── Payload builder ────────────────────────────────────────────────────────
function buildPayload(status) {
  const price         = parseFloat(draft.value.price)
  const originalPrice = parseFloat(draft.value.original_price)
  return {
    title:                  draft.value.title,
    description:            draft.value.description,
    brand_id:               draft.value.brand_id || null,
    category_id:            draft.value.category_id || null,
    condition:              draft.value.condition || null,
    size:                   effectiveSize.value || null,
    color:                  draft.value.color || null,
    material:               draft.value.material || null,
    measurements:           draft.value.measurements,
    price_cents:            price > 0 ? Math.round(price * 100) : null,
    compare_at_price_cents: originalPrice > 0 ? Math.round(originalPrice * 100) : null,
    accepts_offer:          draft.value.accepts_offer,
    image_paths:            draft.value.images.map(i => i.path),
    status,
  }
}

// ── Save draft ─────────────────────────────────────────────────────────────
async function saveDraft(explicit = false) {
  saving.value = true
  try {
    if (productId.value) {
      await api.put(`/seller/products/${productId.value}`, buildPayload('draft'))
    } else {
      const { data } = await api.post('/seller/products', buildPayload('draft'))
      const newId = data.data?.id ?? data.id
      productId.value = newId
      router.replace({ name: 'seller-listing-edit', params: { id: newId } })
    }
    if (explicit) ui.toastSuccess('Rascunho salvo!')
  } catch (err) {
    if (explicit) ui.toastError(err.response?.data?.message ?? 'Erro ao salvar rascunho.')
  } finally {
    saving.value = false
  }
}

// ── Upload proofs after product is saved ───────────────────────────────────
async function uploadProofs(id) {
  const enabled = proofs.value.filter(p => p.enabled)
  await Promise.all(
    enabled.map(async (proof) => {
      try {
        const form = new FormData()
        form.append('type', proof.type)
        if (proof.notes)   form.append('notes', proof.notes)
        if (proof.file)    form.append('image', proof.file)
        await api.post(`/seller/products/${id}/proofs`, form, {
          headers: { 'Content-Type': 'multipart/form-data' },
        })
      } catch { /* non-fatal — product is saved regardless */ }
    })
  )
}

// ── Validate step before advancing ────────────────────────────────────────
function validateStep(n) {
  switch (n) {
    case 1:
      if (!draft.value.images.length) { ui.toastError('Adicione pelo menos 1 foto.'); return false }
      break
    case 2:
      if (!draft.value.title.trim())       { ui.toastError('Informe o título.'); return false }
      if (!draft.value.brand_id)           { ui.toastError('Selecione a marca.'); return false }
      if (!draft.value.category_id)        { ui.toastError('Selecione a categoria.'); return false }
      if (!draft.value.description.trim()) { ui.toastError('A descrição é obrigatória.'); return false }
      break
    case 3:
      if (!draft.value.condition)     { ui.toastError('Selecione a condição.'); return false }
      if (!effectiveSize.value.trim()) { ui.toastError('Informe o tamanho.'); return false }
      if (!draft.value.color.trim())  { ui.toastError('Informe a cor.'); return false }
      break
    case 4:
      if (!draft.value.price || parseFloat(draft.value.price) < 1) {
        ui.toastError('Informe o preço.')
        return false
      }
      break
  }
  return true
}

async function nextStep() {
  if (!validateStep(step.value)) return
  // Only auto-save once title exists (step 2 requires it, so step >= 2 is safe)
  if (step.value >= 2 && draft.value.title.trim()) await saveDraft(false)
  step.value++
}

async function prevStep() {
  if (draft.value.title.trim()) await saveDraft(false)
  step.value--
}

// ── Submit ─────────────────────────────────────────────────────────────────
async function submit() {
  for (let n = 1; n <= 4; n++) {
    if (!validateStep(n)) { step.value = n; return }
  }
  if (plan.listingsAtLimit) return

  submitting.value = true
  try {
    let id = productId.value
    if (id) {
      await api.put(`/seller/products/${id}`, buildPayload('pending_review'))
    } else {
      const { data } = await api.post('/seller/products', buildPayload('pending_review'))
      id = data.data?.id ?? data.id
    }
    await uploadProofs(id)
    ui.toastSuccess('Anúncio enviado para análise.')
    router.push({ name: 'seller-listings' })
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao publicar anúncio.')
  } finally {
    submitting.value = false
  }
}

// ── Computed helpers for review step ──────────────────────────────────────
const conditionLabel = computed(() =>
  CONDITIONS.find(c => c.value === draft.value.condition)?.label ?? draft.value.condition
)
const brandLabel = computed(() =>
  (brands.value ?? []).find(b => String(b.id) === String(draft.value.brand_id))?.name ?? ''
)
const categoryLabel = computed(() =>
  flatCategories.value.find(c => String(c.id) === String(draft.value.category_id))?.name ?? ''
)
const hasProofs = computed(() => proofs.value.some(p => p.enabled))
</script>

<template>
  <div class="max-w-2xl">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
      <h1 class="font-display text-3xl" style="color: var(--color-ink)">
        {{ isEdit ? 'Editar anúncio' : 'Novo anúncio' }}
      </h1>
      <button
        class="text-sm hover:underline"
        style="color: var(--color-ink-muted); font-family: var(--font-ui)"
        @click="router.push({ name: 'seller-listings' })"
      >← Voltar</button>
    </div>

    <PlanUpgradePrompt v-if="plan.listingsAtLimit && !isEdit" feature="Mais anúncios ativos" upgrade-to="pro" class="mb-6" />

    <!-- Stepper -->
    <div class="flex items-center gap-0 mb-8">
      <template v-for="(s, i) in STEPS" :key="s.n">
        <div v-if="i > 0" class="flex-1 h-px" :style="step > i ? 'background-color: var(--color-ink)' : 'background-color: var(--color-hairline)'" />
        <button
          class="flex items-center gap-1.5 shrink-0"
          :class="step === s.n ? 'opacity-100' : 'opacity-50'"
          @click="step > s.n ? (step = s.n) : null"
        >
          <span
            class="w-6 h-6 flex items-center justify-center text-xs"
            :style="step > s.n
              ? 'background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius)'
              : step === s.n
                ? 'background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
                : 'background-color: var(--color-hairline); color: var(--color-ink-muted); border-radius: var(--radius)'"
            style="font-family: var(--font-mono)"
          >{{ step > s.n ? '✓' : s.n }}</span>
          <span class="text-xs hidden sm:block" style="font-family: var(--font-ui)">{{ s.label }}</span>
        </button>
      </template>
    </div>

    <!-- ── Step 1: Fotos ── -->
    <div v-if="step === 1">
      <h2 class="font-display text-2xl mb-2" style="color: var(--color-ink)">Fotos da peça</h2>
      <p class="text-sm mb-6" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Adicione até 10 fotos. A primeira será a capa. Fotos nítidas aumentam muito as chances de venda.
      </p>

      <div class="grid grid-cols-3 gap-3 mb-4">
        <div
          v-for="(img, i) in draft.images"
          :key="i"
          class="relative aspect-square border overflow-hidden"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <img :src="img.url" class="w-full h-full object-cover" />
          <div
            class="absolute inset-0 flex items-center justify-center gap-2 opacity-0 hover:opacity-100 transition-opacity"
            style="background: rgba(22,19,15,0.55)"
          >
            <button v-if="i > 0" class="w-7 h-7 text-xs flex items-center justify-center" style="background: var(--color-paper); border-radius: var(--radius)" @click="moveImage(i, i-1)">←</button>
            <button class="w-7 h-7 text-xs flex items-center justify-center" style="background: var(--color-accent); color: var(--color-paper); border-radius: var(--radius)" @click="removeImage(i)">✕</button>
            <button v-if="i < draft.images.length - 1" class="w-7 h-7 text-xs flex items-center justify-center" style="background: var(--color-paper); border-radius: var(--radius)" @click="moveImage(i, i+1)">→</button>
          </div>
          <span v-if="i === 0" class="absolute top-1 left-1 text-xs px-1.5 py-0.5" style="background: var(--color-ink); color: var(--color-paper); border-radius: var(--radius); font-family: var(--font-mono)">CAPA</span>
        </div>

        <label
          v-if="draft.images.length < 10"
          class="aspect-square border-2 border-dashed flex items-center justify-center cursor-pointer hover:bg-surface transition-colors"
          style="border-color: var(--color-hairline); border-radius: var(--radius)"
        >
          <div class="text-center">
            <p class="text-2xl mb-1" style="color: var(--color-ink-muted)">{{ uploadingImages ? '⏳' : '+' }}</p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
              {{ uploadingImages ? 'Enviando...' : 'Adicionar foto' }}
            </p>
          </div>
          <input type="file" accept="image/*" multiple class="sr-only" :disabled="uploadingImages" @change="handleImageUpload" />
        </label>
      </div>
    </div>

    <!-- ── Step 2: Descrição ── -->
    <div v-else-if="step === 2">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Descrição</h2>
      <div class="flex flex-col gap-4">

        <AppInput v-model="draft.title" label="Título do anúncio *" placeholder="Ex: Bolsa Gucci Marmont 22cm" />

        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Marca *</label>
          <select
            v-model="draft.brand_id"
            class="w-full px-3 py-2.5 text-sm outline-none border"
            style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
          >
            <option value="">Selecionar marca</option>
            <option v-for="b in (brands ?? [])" :key="b.id" :value="b.id">{{ b.name }}</option>
          </select>
        </div>

        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Categoria *</label>
          <select
            v-model="draft.category_id"
            class="w-full px-3 py-2.5 text-sm outline-none border"
            style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
          >
            <option value="">Selecionar categoria</option>
            <option v-for="c in flatCategories" :key="c.id" :value="c.id">{{ c.name }}</option>
          </select>
        </div>

        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Descrição *</label>
          <textarea
            v-model="draft.description"
            rows="6"
            placeholder="Descreva a peça com detalhes: história, estado real, medidas, coleção, autenticidade..."
            class="w-full px-3 py-2.5 text-sm outline-none border resize-none leading-relaxed"
            style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
          />
          <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
            Mínimo 20 caracteres. Boas descrições vendem mais rápido.
          </p>
        </div>

      </div>
    </div>

    <!-- ── Step 3: Detalhes ── -->
    <div v-else-if="step === 3">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Condição e detalhes</h2>
      <div class="flex flex-col gap-5">

        <!-- Condição -->
        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-2 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Condição *</label>
          <div class="flex flex-col gap-2">
            <label
              v-for="c in CONDITIONS"
              :key="c.value"
              class="flex items-center gap-3 p-3 border cursor-pointer transition-all"
              :style="draft.condition === c.value
                ? 'border-color: var(--color-ink); background-color: var(--color-surface); border-radius: var(--radius)'
                : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
            >
              <input type="radio" v-model="draft.condition" :value="c.value" class="sr-only" />
              <span
                class="w-4 h-4 border-2 rounded-full flex items-center justify-center shrink-0"
                :style="draft.condition === c.value ? 'border-color: var(--color-ink); background-color: var(--color-ink)' : 'border-color: var(--color-hairline)'"
              >
                <span v-if="draft.condition === c.value" class="w-1.5 h-1.5 rounded-full" style="background-color: var(--color-paper)" />
              </span>
              <span class="text-sm" style="font-family: var(--font-mono); color: var(--color-ink)">{{ c.label }}</span>
            </label>
          </div>
        </div>

        <!-- Tamanho -->
        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-2 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Tamanho *</label>
          <div class="flex flex-wrap gap-2 mb-2">
            <button
              v-for="sz in sizePresets"
              :key="sz"
              type="button"
              class="px-3 py-1.5 text-sm border transition-all"
              :style="draft.size === sz
                ? 'border-color: var(--color-ink); background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
                : 'border-color: var(--color-hairline); color: var(--color-ink); border-radius: var(--radius)'"
              @click="draft.size = sz"
            >{{ sz }}</button>
          </div>
          <input
            v-if="draft.size === 'Outro'"
            v-model="draft.size_custom"
            type="text"
            placeholder="Digite o tamanho..."
            class="w-full px-3 py-2.5 text-sm outline-none border mt-2"
            style="border-color: var(--color-ink); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
          />
        </div>

        <!-- Cor -->
        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-2 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Cor *</label>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="c in COLORS"
              :key="c.value"
              type="button"
              class="flex items-center gap-1.5 px-3 py-1.5 text-sm border transition-all"
              :style="draft.color === c.value
                ? 'border-color: var(--color-ink); background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
                : 'border-color: var(--color-hairline); color: var(--color-ink); border-radius: var(--radius)'"
              @click="draft.color = c.value"
            >
              <span
                class="w-3 h-3 rounded-full shrink-0 border"
                :style="c.hex
                  ? `background-color: ${c.hex}; border-color: rgba(0,0,0,0.18)`
                  : 'background: linear-gradient(135deg,#e91e63 0%,#fdd835 33%,#2196f3 66%,#388e3c 100%); border-color: rgba(0,0,0,0.18)'"
              />
              {{ c.value }}
            </button>
          </div>
        </div>

        <!-- Material -->
        <AppInput v-model="draft.material" label="Material (opcional)" placeholder="Ex: Couro bovino, algodão, poliéster..." />

        <!-- Medidas -->
        <div v-if="measurementFields.length">
          <label class="text-xs font-medium tracking-wider uppercase mb-2 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Medidas (opcional)</label>
          <div class="grid grid-cols-2 gap-3">
            <div v-for="f in measurementFields" :key="f.key">
              <label class="text-xs mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">{{ f.label }}</label>
              <div class="flex items-center border" style="border-color: var(--color-hairline); border-radius: var(--radius)">
                <input
                  v-model="draft.measurements[f.key]"
                  type="number"
                  step="0.1"
                  min="0"
                  :placeholder="'0'"
                  class="flex-1 px-3 py-2 text-sm outline-none"
                  style="background: transparent; font-family: var(--font-ui); color: var(--color-ink)"
                />
                <span class="px-2 text-xs" style="color: var(--color-ink-muted); border-left: 1px solid var(--color-hairline); font-family: var(--font-mono)">{{ f.unit }}</span>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- ── Step 4: Preço ── -->
    <div v-else-if="step === 4">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Preço</h2>
      <div class="flex flex-col gap-4">

        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Seu preço (R$) *</label>
          <div class="flex items-center border" style="border-color: var(--color-hairline); border-radius: var(--radius)">
            <span class="px-3 py-2.5 font-display text-lg border-r" style="color: var(--color-ink); border-color: var(--color-hairline)">R$</span>
            <input
              v-model="draft.price"
              type="number"
              step="0.01"
              min="1"
              placeholder="0,00"
              class="flex-1 px-3 py-2.5 text-sm outline-none"
              style="background: transparent; font-family: var(--font-ui); color: var(--color-ink)"
            />
          </div>
        </div>

        <div>
          <label class="text-xs font-medium tracking-wider uppercase mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Preço original / etiqueta (R$) — opcional</label>
          <div class="flex items-center border" style="border-color: var(--color-hairline); border-radius: var(--radius)">
            <span class="px-3 py-2.5 font-display text-lg border-r" style="color: var(--color-ink-muted); border-color: var(--color-hairline)">R$</span>
            <input
              v-model="draft.original_price"
              type="number"
              step="0.01"
              min="1"
              placeholder="0,00"
              class="flex-1 px-3 py-2.5 text-sm outline-none"
              style="background: transparent; font-family: var(--font-ui); color: var(--color-ink)"
            />
          </div>
          <p class="text-xs mt-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Exibe a porcentagem de desconto para o comprador.</p>
        </div>

        <div class="flex items-center gap-3 opacity-50 cursor-not-allowed">
          <input type="checkbox" class="w-4 h-4" disabled />
          <div>
            <p class="text-sm font-medium flex items-center gap-2" style="color: var(--color-ink); font-family: var(--font-ui)">
              Aceitar propostas
              <span class="text-xs px-1.5 py-0.5" style="background-color: var(--color-hairline); color: var(--color-ink-muted); border-radius: var(--radius); font-family: var(--font-mono)">EM BREVE</span>
            </p>
            <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Compradores poderão enviar uma oferta menor.</p>
          </div>
        </div>

        <!-- Estimativa de repasse -->
        <div class="p-4 border" style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-surface)">
          <p class="text-xs font-semibold uppercase tracking-wider mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Estimativa de repasse</p>
          <div class="flex flex-col gap-1 text-sm" style="font-family: var(--font-ui)">
            <div class="flex justify-between">
              <span style="color: var(--color-ink-muted)">Preço de venda</span>
              <span style="color: var(--color-ink)">R$ {{ draft.price || '—' }}</span>
            </div>
            <div class="flex justify-between">
              <span style="color: var(--color-ink-muted)">Comissão ({{ (plan.commissionRate * 100).toFixed(0) }}% — plano {{ plan.currentPlanSlug }})</span>
              <span style="color: var(--color-accent)">−R$ {{ draft.price ? (parseFloat(draft.price) * plan.commissionRate).toFixed(2) : '—' }}</span>
            </div>
            <div class="flex justify-between font-semibold pt-2 mt-1 border-t" style="border-color: var(--color-hairline)">
              <span style="color: var(--color-ink)">Você recebe</span>
              <span style="color: var(--color-verified)">R$ {{ draft.price ? (parseFloat(draft.price) * (1 - plan.commissionRate)).toFixed(2) : '—' }}</span>
            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- ── Step 5: Comprovação ── -->
    <div v-else-if="step === 5">
      <h2 class="font-display text-2xl mb-2" style="color: var(--color-ink)">Comprovação de originalidade</h2>
      <p class="text-sm mb-6" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Opcional — mas muito valorizado. Adicionar comprovantes aumenta a confiança dos compradores e pode acelerar a aprovação.
      </p>

      <div class="flex flex-col gap-3">
        <div
          v-for="(proof, idx) in proofs"
          :key="proof.type"
          class="border transition-all overflow-hidden"
          :style="proof.enabled
            ? 'border-color: var(--color-ink); border-radius: var(--radius)'
            : 'border-color: var(--color-hairline); border-radius: var(--radius)'"
        >
          <!-- Header row (always visible) -->
          <label class="flex items-start gap-3 p-4 cursor-pointer">
            <input type="checkbox" v-model="proof.enabled" class="w-4 h-4 mt-0.5 shrink-0" />
            <div class="flex-1">
              <p class="text-sm font-medium" style="color: var(--color-ink); font-family: var(--font-ui)">
                {{ PROOF_TYPES[idx].label }}
              </p>
              <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                {{ PROOF_TYPES[idx].hint }}
              </p>
            </div>
          </label>

          <!-- Expanded fields -->
          <div v-if="proof.enabled" class="px-4 pb-4 flex flex-col gap-3" style="border-top: 1px solid var(--color-hairline)">

            <!-- Image upload (if type supports) -->
            <div v-if="PROOF_TYPES[idx].hasImage">
              <label class="text-xs mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Foto do comprovante (opcional)</label>
              <div v-if="proof.imageUrl" class="relative w-32 h-32 mb-2">
                <img :src="proof.imageUrl" class="w-full h-full object-cover" style="border-radius: var(--radius)" />
                <button
                  class="absolute top-1 right-1 w-5 h-5 text-xs flex items-center justify-center"
                  style="background: var(--color-accent); color: var(--color-paper); border-radius: 50%"
                  type="button"
                  @click="proof.file = null; proof.imageUrl = null"
                >✕</button>
              </div>
              <label
                v-else
                class="inline-flex items-center gap-2 px-3 py-2 text-xs border border-dashed cursor-pointer"
                style="border-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink-muted); font-family: var(--font-ui)"
              >
                + Enviar foto
                <input type="file" accept="image/*" class="sr-only" @change="handleProofImage(proof, $event)" />
              </label>
            </div>

            <!-- Notes / code -->
            <div>
              <label class="text-xs mb-1 block" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
                {{ proof.type === 'serial_code' ? 'Código' : 'Observações (opcional)' }}
              </label>
              <input
                v-model="proof.notes"
                type="text"
                :placeholder="proof.type === 'serial_code' ? 'Ex: SN123456789' : 'Ex: Comprado em 2022 na loja oficial'"
                class="w-full px-3 py-2 text-sm outline-none border"
                style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
              />
            </div>

          </div>
        </div>
      </div>

      <p class="text-xs mt-4" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        Os comprovantes são compartilhados apenas com a equipe de moderação e, após aprovação, exibidos de forma resumida no anúncio.
      </p>
    </div>

    <!-- ── Step 6: Revisão ── -->
    <div v-else-if="step === 6">
      <h2 class="font-display text-2xl mb-6" style="color: var(--color-ink)">Revisar e publicar</h2>

      <!-- Fotos -->
      <div class="grid grid-cols-4 gap-2 mb-4">
        <div v-for="(img, i) in draft.images.slice(0, 8)" :key="i" class="aspect-square overflow-hidden" style="border-radius: var(--radius)">
          <img :src="img.url" class="w-full h-full object-cover" />
        </div>
      </div>

      <!-- Resumo -->
      <div class="border p-4 flex flex-col gap-2 mb-4" style="border-color: var(--color-hairline); border-radius: var(--radius)">
        <p class="font-display text-xl" style="color: var(--color-ink)">{{ draft.title }}</p>
        <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
          {{ brandLabel }}<span v-if="brandLabel && categoryLabel"> · </span>{{ categoryLabel }}
        </p>
        <p class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
          {{ conditionLabel }}<span v-if="effectiveSize"> · Tam. {{ effectiveSize }}</span><span v-if="draft.color"> · {{ draft.color }}</span>
        </p>
        <p class="font-display text-2xl mt-1" style="color: var(--color-accent)">R$ {{ draft.price }}</p>
        <p v-if="draft.accepts_offer" class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">✓ Aceita propostas</p>
        <div v-if="hasProofs" class="flex items-center gap-1.5 mt-1">
          <span class="text-xs px-2 py-0.5" style="background-color: var(--color-surface); border: 1px solid var(--color-hairline); border-radius: var(--radius); color: var(--color-ink-muted); font-family: var(--font-ui)">
            ✓ Documentação anexada
          </span>
        </div>
      </div>

      <!-- Descrição preview -->
      <div class="border p-4 mb-4" style="border-color: var(--color-hairline); border-radius: var(--radius)">
        <p class="text-xs font-medium uppercase tracking-wider mb-2" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Descrição</p>
        <p class="text-sm leading-relaxed" style="color: var(--color-ink); font-family: var(--font-ui); white-space: pre-wrap">{{ draft.description }}</p>
      </div>

      <p class="text-sm p-3 border" style="border-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink-muted); font-family: var(--font-ui)">
        Após publicar, seu anúncio passará por moderação antes de aparecer nas buscas. Você receberá uma notificação quando aprovado.
      </p>
    </div>

    <!-- Navegação -->
    <div class="flex items-center justify-between mt-8 pt-6" style="border-top: 1px solid var(--color-hairline)">
      <AppButton v-if="step > 1" variant="ghost" @click="prevStep">← Voltar</AppButton>
      <div v-else />

      <div class="flex gap-2">
        <AppButton variant="secondary" :loading="saving" @click="saveDraft(true)">Salvar rascunho</AppButton>
        <AppButton
          v-if="step < 6"
          variant="primary"
          @click="nextStep"
        >
          Continuar →
        </AppButton>
        <AppButton
          v-else
          variant="primary"
          :loading="submitting"
          :disabled="plan.listingsAtLimit"
          @click="submit"
        >
          Publicar para análise
        </AppButton>
      </div>
    </div>
  </div>
</template>
