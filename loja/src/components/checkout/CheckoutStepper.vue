<script setup>
defineProps({
  steps: { type: Array, required: true },  // [{ key, label }]
  current: { type: String, required: true },
})

const emit = defineEmits(['go'])
</script>

<template>
  <nav class="flex items-center gap-0" aria-label="Etapas do checkout">
    <template v-for="(step, i) in steps" :key="step.key">
      <!-- Separador -->
      <div
        v-if="i > 0"
        class="h-px flex-1 mx-1"
        :style="steps.findIndex(s => s.key === current) > i - 1
          ? 'background-color: var(--color-ink)'
          : 'background-color: var(--color-hairline)'"
      />

      <button
        class="flex items-center gap-2 text-xs shrink-0 transition-opacity"
        :class="step.key === current ? 'opacity-100' : 'opacity-50'"
        :disabled="steps.findIndex(s => s.key === current) < i"
        @click="$emit('go', step.key)"
      >
        <!-- Número / check -->
        <span
          class="w-6 h-6 flex items-center justify-center text-xs font-semibold"
          :style="step.key === current
            ? 'background-color: var(--color-ink); color: var(--color-paper); border-radius: var(--radius)'
            : steps.findIndex(s => s.key === current) > i
              ? 'background-color: var(--color-verified); color: var(--color-paper); border-radius: var(--radius)'
              : 'background-color: var(--color-hairline); color: var(--color-ink-muted); border-radius: var(--radius)'"
          style="font-family: var(--font-mono)"
        >
          {{ steps.findIndex(s => s.key === current) > i ? '✓' : i + 1 }}
        </span>
        <span
          class="hidden sm:block"
          :style="step.key === current
            ? 'color: var(--color-ink); font-weight: 600'
            : 'color: var(--color-ink-muted)'"
          style="font-family: var(--font-ui)"
        >{{ step.label }}</span>
      </button>
    </template>
  </nav>
</template>
