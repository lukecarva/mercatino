<script setup>
defineProps({
  variant: {
    type: String,
    default: 'primary',
    validator: v => ['primary', 'secondary', 'ghost', 'danger'].includes(v),
  },
  size: {
    type: String,
    default: 'md',
    validator: v => ['sm', 'md', 'lg'].includes(v),
  },
  loading: Boolean,
  disabled: Boolean,
  type: { type: String, default: 'button' },
})
</script>

<template>
  <button
    :type="type"
    :disabled="disabled || loading"
    :class="[
      variant === 'primary'   && 'btn-primary',
      variant === 'secondary' && 'btn-secondary',
      variant === 'danger'    && 'btn-primary',
      variant === 'ghost'     && 'btn-ghost',
      size === 'sm' && 'btn--sm',
      size === 'lg' && 'btn--lg',
    ]"
    :style="variant === 'danger' ? 'background-color: var(--color-ink)' : ''"
  >
    <span
      v-if="loading"
      style="
        display: inline-block;
        width: 14px; height: 14px;
        border: 2px solid currentColor;
        border-top-color: transparent;
        border-radius: 50%;
        animation: spin 0.7s linear infinite;
        flex-shrink: 0;
      "
      aria-hidden="true"
    />
    <slot />
  </button>
</template>

<style>
/* Tamanhos sobrescrevem o padding do btn-primary/secondary */
.btn--sm { padding: 8px 16px !important; font-size: 11px !important; }
.btn--lg { padding: 16px 36px !important; font-size: 14px !important; }

.btn-ghost {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 8px 4px;
  background: none;
  border: none;
  font-family: var(--font-ui);
  font-size: 13px;
  color: var(--color-ink-muted);
  cursor: pointer;
  text-decoration: underline;
  text-underline-offset: 3px;
  transition: color 100ms ease;
}
.btn-ghost:hover { color: var(--color-ink); }
.btn-ghost:disabled { opacity: 0.4; cursor: not-allowed; }

@keyframes spin { to { transform: rotate(360deg); } }
</style>
