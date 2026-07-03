<script setup>
defineProps({ page: String })
</script>
<template>
  <div class="px-4 md:px-8 py-8 max-w-[1440px] mx-auto">
    <p class="font-mono text-sm" style="color: var(--color-ink-muted)">{{ page?.toUpperCase() }} — EM CONSTRUÇÃO</p>
  </div>
</template>
