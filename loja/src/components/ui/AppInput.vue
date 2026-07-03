<script setup>
import { ref, computed } from 'vue'

const props = defineProps({
  modelValue: [String, Number],
  label: String,
  placeholder: String,
  type: { type: String, default: 'text' },
  error: String,
  disabled: Boolean,
  required: Boolean,
  showToggle: { type: Boolean, default: false },
})
defineEmits(['update:modelValue'])

const showPassword = ref(false)
const inputType = computed(() => {
  if (props.type === 'password' && props.showToggle) {
    return showPassword.value ? 'text' : 'password'
  }
  return props.type
})
</script>

<template>
  <div class="flex flex-col gap-1">
    <label v-if="label" class="text-xs font-medium tracking-wider uppercase" style="color: var(--color-ink-muted); font-family: var(--font-ui)">
      {{ label }}<span v-if="required" style="color: var(--color-accent)"> *</span>
    </label>
    <div class="relative">
      <input
        :type="inputType"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        class="w-full px-3 py-2.5 text-sm outline-none transition-colors border"
        :class="showToggle && type === 'password' ? 'pr-10' : ''"
        :style="`
          background-color: var(--color-surface);
          color: var(--color-ink);
          border-color: ${error ? 'var(--color-accent)' : 'var(--color-hairline)'};
          border-radius: var(--radius);
          font-family: var(--font-ui);
        `"
        @input="$emit('update:modelValue', $event.target.value)"
      />
      <button
        v-if="showToggle && type === 'password'"
        type="button"
        tabindex="-1"
        class="absolute right-3 top-1/2 -translate-y-1/2 text-sm leading-none"
        style="color: var(--color-ink-muted); background: none; border: none; cursor: pointer; padding: 0"
        :aria-label="showPassword ? 'Ocultar senha' : 'Mostrar senha'"
        @click="showPassword = !showPassword"
      >
        {{ showPassword ? '🙈' : '👁' }}
      </button>
    </div>
    <p v-if="error" class="text-xs" style="color: var(--color-accent)">{{ error }}</p>
  </div>
</template>
