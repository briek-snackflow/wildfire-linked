<script setup lang="ts">
import logoUrl from '@/assets/logo.png'
</script>

<template>
  <img :src="logoUrl" alt="Belgium Wildfire Viewer" width="1000" height="300" class="logo" />
</template>

<style scoped lang="scss">
.logo {
  width: auto;
  height: 2.75rem;

  @include respond-to('md') {
    height: 3.5rem;
  }
}
</style>
