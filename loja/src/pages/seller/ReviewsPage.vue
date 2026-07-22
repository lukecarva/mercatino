<script setup>
import { ref } from 'vue'
import { useQuery, useQueryClient } from '@tanstack/vue-query'
import AppSkeleton from '@/components/ui/AppSkeleton.vue'
import AppButton from '@/components/ui/AppButton.vue'
import { useUiStore } from '@/stores/ui'
import { formatDate } from '@/lib/formatters'
import api from '@/lib/api'

const ui = useUiStore()
const qc = useQueryClient()

const { data: reviews, isLoading } = useQuery({
  queryKey: ['seller-reviews'],
  queryFn: () => api.get('/seller/reviews').then(r => r.data.data).catch(() => []),
})

// Estado de resposta
const replyingId  = ref(null)
const replyText   = ref('')
const replyLoading = ref(false)

async function submitReply(reviewId) {
  if (!replyText.value.trim()) return
  replyLoading.value = true
  try {
    await api.post(`/reviews/${reviewId}/reply`, { reply: replyText.value.trim() })
    ui.toastSuccess('Resposta publicada!')
    await qc.invalidateQueries({ queryKey: ['seller-reviews'] })
    replyingId.value = null
    replyText.value  = ''
  } catch (err) {
    ui.toastError(err.response?.data?.message ?? 'Erro ao responder avaliação.')
  } finally {
    replyLoading.value = false
  }
}

// Estrelas
function stars(rating) {
  return Array.from({ length: 5 }, (_, i) => i < rating ? '★' : '☆').join('')
}

// Média
const avgRating = (reviews) => {
  if (!reviews?.length) return null
  return (reviews.reduce((s, r) => s + r.rating, 0) / reviews.length).toFixed(1)
}
</script>

<template>
  <div class="flex flex-col gap-6">
    <div class="flex items-center justify-between">
      <h1 class="font-display text-3xl" style="color: var(--color-ink)">Avaliações</h1>
      <div v-if="reviews?.length" class="text-right">
        <p class="font-display text-3xl" style="color: var(--color-ink)">{{ avgRating(reviews) }}</p>
        <p class="text-xs" style="color: var(--color-verified); font-family: var(--font-mono)">★ de {{ reviews.length }} avaliações</p>
      </div>
    </div>

    <div v-if="isLoading" class="flex flex-col gap-4">
      <AppSkeleton v-for="i in 3" :key="i" height="120px" />
    </div>

    <div v-else-if="!reviews?.length" class="py-16 text-center">
      <p class="font-display text-2xl mb-2" style="color: var(--color-ink)">Nenhuma avaliação ainda</p>
      <p class="text-sm" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
        As avaliações aparecem após a conclusão dos pedidos.
      </p>
    </div>

    <div v-else class="flex flex-col gap-4">
      <div
        v-for="review in reviews"
        :key="review.id"
        class="border p-5"
        style="border-color: var(--color-hairline); border-radius: var(--radius)"
      >
        <!-- Cabeçalho -->
        <div class="flex items-start justify-between gap-4 mb-3">
          <div>
            <div class="flex items-center gap-2 mb-1">
              <span class="text-base" style="color: var(--color-verified); font-family: var(--font-mono)">
                {{ stars(review.rating) }}
              </span>
              <span class="text-sm font-semibold" style="color: var(--color-ink); font-family: var(--font-ui)">
                {{ review.reviewer?.name }}
              </span>
            </div>
            <p v-if="review.product?.title" class="text-xs" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
              Re: {{ review.product.title }}
            </p>
          </div>
          <p class="text-xs shrink-0" style="color: var(--color-ink-muted); font-family: var(--font-mono)">
            {{ formatDate(review.created_at) }}
          </p>
        </div>

        <!-- Comentário -->
        <p class="text-sm leading-relaxed mb-3" style="color: var(--color-ink); font-family: var(--font-ui)">
          {{ review.comment }}
        </p>

        <!-- Critérios (se existir) -->
        <div v-if="review.criteria_json" class="flex flex-wrap gap-3 mb-3">
          <span
            v-for="(val, key) in review.criteria_json"
            :key="key"
            class="text-xs px-2 py-0.5 border"
            style="border-color: var(--color-hairline); border-radius: var(--radius); color: var(--color-ink-muted); font-family: var(--font-mono)"
          >
            {{ key }}: {{ val }}/5
          </span>
        </div>

        <!-- Resposta existente -->
        <div
          v-if="review.reply"
          class="mt-3 pl-4 border-l-2 text-sm"
          style="border-color: var(--color-hairline)"
        >
          <p class="text-xs font-semibold mb-1" style="color: var(--color-ink-muted); font-family: var(--font-ui)">Sua resposta:</p>
          <p class="leading-relaxed" style="color: var(--color-ink); font-family: var(--font-ui)">{{ review.reply }}</p>
        </div>

        <!-- Botão + form de resposta -->
        <div v-else class="mt-3">
          <button
            v-if="replyingId !== review.id"
            class="text-xs hover:underline"
            style="color: var(--color-accent); font-family: var(--font-ui)"
            @click="replyingId = review.id; replyText = ''"
          >
            Responder avaliação
          </button>

          <div v-else class="flex flex-col gap-2">
            <textarea
              v-model="replyText"
              rows="3"
              placeholder="Escreva sua resposta..."
              class="w-full px-3 py-2 text-sm border outline-none resize-none"
              style="border-color: var(--color-hairline); border-radius: var(--radius); background-color: var(--color-paper); font-family: var(--font-ui); color: var(--color-ink)"
            />
            <div class="flex gap-2">
              <AppButton variant="ghost" size="sm" @click="replyingId = null">Cancelar</AppButton>
              <AppButton variant="primary" size="sm" :loading="replyLoading" @click="submitReply(review.id)">Publicar resposta</AppButton>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
