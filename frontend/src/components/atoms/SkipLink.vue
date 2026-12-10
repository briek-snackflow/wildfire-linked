<script setup lang="ts">
import { nextTick } from 'vue'

const props = defineProps<{
  target: string
}>()

async function skip(): Promise<void> {
  await nextTick()
  document.getElementById(props.target)?.focus()
}
</script>

<template>
  <a :href="`#${target}`" class="skip-link" @click.prevent="skip">
    <slot />
  </a>
</template>

<style scoped lang="scss">
.skip-link {
  position: fixed;
  top: spacing(2);
  left: spacing(2);
  z-index: $z-modal;
  padding: spacing(2) spacing(4);
  color: $color-white;
  font-weight: $font-weight-medium;
  background-color: $color-primary-dark;
  border-radius: $radius-md;
  transform: translateY(-200%);

  &:hover {
    color: $color-white;
  }

  &:focus {
    transform: none;
  }
}
</style>
