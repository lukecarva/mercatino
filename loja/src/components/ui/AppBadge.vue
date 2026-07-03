<script setup>
defineProps({
  variant: {
    type: String,
    default: 'default',
    validator: (v) => ['default', 'accent', 'verified', 'foil', 'muted'].includes(v),
  },
})
</script>

<template>
  <span
    class="inline-flex items-center px-2 py-0.5 text-xs font-medium tracking-wider uppercase"
    :style="`
      border-radius: var(--radius);
      font-family: var(--font-ui);
      ${variant === 'default' ? 'background: var(--color-hairline); color: var(--color-ink)' : ''}
      ${variant === 'accent' ? 'background: var(--color-accent); color: var(--color-paper)' : ''}
      ${variant === 'verified' ? 'background: var(--color-verified); color: var(--color-paper)' : ''}
      ${variant === 'foil' ? 'background: var(--color-verified-foil); color: var(--color-paper)' : ''}
      ${variant === 'muted' ? 'background: transparent; color: var(--color-ink-muted); border: 1px solid var(--color-hairline)' : ''}
    `"
  >
    <slot />
  </span>
</template>
