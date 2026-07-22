<script setup>
defineProps({
  slug: { type: String, default: 'vitrine' },
})

const PLAN_STYLES = {
  vitrine: { label: 'Vitrine', bg: 'var(--color-hairline)', color: 'var(--color-ink-muted)' },
  pro:     { label: 'Pró',     bg: 'var(--color-ink)',      color: 'var(--color-paper)' },
  atelier: { label: 'Atelier', bg: 'var(--color-verified-foil)', color: 'var(--color-paper)' },
}
</script>

<template>
  <span
    class="inline-flex items-center px-2.5 py-1 text-xs font-semibold tracking-wider"
    :style="`
      background-color: ${PLAN_STYLES[slug]?.bg ?? PLAN_STYLES.vitrine.bg};
      color: ${PLAN_STYLES[slug]?.color ?? PLAN_STYLES.vitrine.color};
      border-radius: var(--radius);
      font-family: var(--font-mono);
    `"
  >
    {{ PLAN_STYLES[slug]?.label ?? slug.toUpperCase() }}
  </span>
</template>
