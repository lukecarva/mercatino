<script setup>
defineProps({
  condition: { type: String, required: true },
  size: String,
})

const CONDITION_LABELS = {
  new_tag:   'Novo com etiqueta',
  new:       'Novo',
  like_new:  'Seminovo',
  very_good: 'Muito bom',
  good:      'Bom estado',
  fair:      'Usado',
}
</script>

<template>
  <span
    class="inline-block text-xs border px-2 py-0.5"
    style="font-family: var(--font-mono); color: var(--color-ink-muted); border-color: var(--color-hairline); border-radius: var(--radius); letter-spacing: 0.04em"
  >
    {{ CONDITION_LABELS[condition] ?? condition }}
    <template v-if="size"> · {{ size }}</template>
  </span>
</template>
