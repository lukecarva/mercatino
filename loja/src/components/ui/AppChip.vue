<script setup>
defineProps({
  label: { type: String, required: true },
  removable: Boolean,
})
defineEmits(['remove'])
</script>

<template>
  <span
    class="inline-flex items-center gap-1 px-2.5 py-1 text-xs border"
    style="border-radius: var(--radius); border-color: var(--color-ink); color: var(--color-ink); font-family: var(--font-ui)"
  >
    {{ label }}
    <button
      v-if="removable"
      type="button"
      class="ml-0.5 leading-none hover:opacity-60 transition-opacity"
      :aria-label="`Remover filtro ${label}`"
      @click="$emit('remove')"
    >
      ×
    </button>
  </span>
</template>
