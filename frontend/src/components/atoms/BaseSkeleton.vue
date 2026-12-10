<script setup lang="ts">
withDefaults(
  defineProps<{
    width?: string
  }>(),
  {
    width: '100%',
  },
)
</script>

<template>
  <span class="skeleton" :style="{ width }" aria-hidden="true"></span>
</template>

<style scoped lang="scss">
.skeleton {
  display: inline-block;
  max-width: 100%;
  height: 1em;
  vertical-align: middle;
  background-color: $color-border;
  border-radius: $radius-sm;

  @include motion-safe {
    background-image: linear-gradient(
      90deg,
      transparent 0%,
      rgb(255 255 255 / 55%) 50%,
      transparent 100%
    );
    background-repeat: no-repeat;
    background-size: 50% 100%;
    animation: shimmer 1.4s ease-in-out infinite;
  }
}

@keyframes shimmer {
  from {
    background-position: -100% 0;
  }

  to {
    background-position: 200% 0;
  }
}
</style>
