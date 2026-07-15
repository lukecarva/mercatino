<script setup>
defineProps({
  tier: {
    type: String,
    default: 'authenticated',
    validator: (v) => ['authenticated', 'expert', 'pending'].includes(v),
  },
  size: { type: String, default: 'md' },
})
</script>

<template>
  <div
    class="seal inline-flex flex-col items-center justify-center relative select-none"
    :class="[size === 'sm' && 'w-14 h-14', size === 'md' && 'w-20 h-20', size === 'lg' && 'w-28 h-28']"
  >
    <!-- Círculo exterior -->
    <svg class="absolute inset-0 w-full h-full" viewBox="0 0 80 80">
      <!-- Borda dupla -->
      <circle cx="40" cy="40" :r="size === 'sm' ? 26 : 36" fill="none"
        :stroke="tier === 'expert' ? 'var(--color-verified-foil)' : 'var(--color-verified)'"
        stroke-width="1.5" />
      <circle cx="40" cy="40" :r="size === 'sm' ? 22 : 31" fill="none"
        :stroke="tier === 'expert' ? 'var(--color-verified-foil)' : 'var(--color-verified)'"
        stroke-width="0.75" />

      <!-- Texto curvo "AUTENTICADO • ORIGINAL" -->
      <path id="top-arc" d="M 10,40 A 30,30 0 1,1 70,40" fill="none" />
      <path id="bot-arc" d="M 10,40 A 30,30 0 0,0 70,40" fill="none" />
      <text
        class="seal-text"
        :fill="tier === 'expert' ? 'var(--color-verified-foil)' : 'var(--color-verified)'"
        font-size="5.5"
        font-family="JetBrains Mono, ui-monospace, monospace"
        letter-spacing="1.5"
      >
        <textPath href="#top-arc" startOffset="10%">AUTENTICADO</textPath>
        <textPath href="#bot-arc" startOffset="10%">ORIGINAL •</textPath>
      </text>
    </svg>

    <!-- Centro -->
    <span
      class="relative z-10 text-center leading-tight"
      :style="`color: ${tier === 'expert' ? 'var(--color-verified-foil)' : 'var(--color-verified)'}; font-family: var(--font-mono)`"
      :class="size === 'sm' ? 'text-[7px]' : 'text-[9px]'"
    >
      <template v-if="tier === 'expert'">
        <div class="font-bold">★</div>
        <div>EXPERT</div>
      </template>
      <template v-else-if="tier === 'pending'">
        <div style="color: var(--color-ink-muted)">...</div>
      </template>
      <template v-else>
        <div class="font-bold">✓</div>
      </template>
    </span>
  </div>
</template>

<style scoped>
.seal {
  animation: none;
}
.seal.animate-stamp {
  animation: stamp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
}
@keyframes stamp {
  0%   { opacity: 0; transform: scale(1.4); }
  100% { opacity: 1; transform: scale(1); }
}
</style>
