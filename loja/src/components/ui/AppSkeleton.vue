<script setup>
defineProps({
  width:   { type: String, default: '100%' },
  height:  { type: String, default: '1rem' },
  rounded: Boolean,
})
</script>

<template>
  <span
    class="skeleton"
    :style="`
      display: block;
      width: ${width};
      height: ${height};
      border-radius: ${rounded ? '9999px' : 'var(--radius)'};
    `"
  />
</template>
