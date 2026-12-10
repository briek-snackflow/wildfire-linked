<template>
  <span class="spinner" aria-hidden="true"></span>
</template>

<style scoped lang="scss">
.spinner {
  display: block;
  width: 2.5rem;
  height: 2.5rem;
  border: 0.25rem solid $color-primary-light;
  border-top-color: $color-primary;
  border-radius: 50%;

  @include motion-safe {
    animation: spin 800ms linear infinite;
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
