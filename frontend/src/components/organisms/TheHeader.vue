<script setup lang="ts">
import AppLogo from '@/components/atoms/AppLogo.vue'
</script>

<template>
  <header class="header">
    <div class="container header_inner">
      <a href="/" class="header_home" aria-label="Wildfire Cases Linked, naar de startpagina">
        <AppLogo />
      </a>
    </div>
  </header>
</template>

<style scoped lang="scss">
.header {
  position: sticky;
  top: 0;
  z-index: $z-header;
  background-color: $color-white;
  border-bottom: 0.0625rem solid $color-border;

  &_inner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-block: spacing(3);
  }

  &_home {
    display: inline-flex;
  }
}
</style>
