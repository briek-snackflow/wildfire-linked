<script setup lang="ts">
import { RouterLink, type RouteLocationRaw } from 'vue-router'

withDefaults(
  defineProps<{
    variant?: 'primary' | 'secondary' | 'ghost' | 'danger' | 'danger-solid'
    size?: 'sm' | 'md' | 'lg'
    type?: 'button' | 'submit' | 'reset'
    disabled?: boolean
    to?: RouteLocationRaw
  }>(),
  {
    variant: 'primary',
    size: 'md',
    type: 'button',
    disabled: false,
    to: undefined,
  },
)
</script>

<template>
  <RouterLink v-if="to" :to="to" class="button" :class="[`button--${variant}`, `button--${size}`]">
    <slot />
  </RouterLink>
  <button
    v-else
    :type="type"
    :disabled="disabled"
    class="button"
    :class="[`button--${variant}`, `button--${size}`]"
  >
    <slot />
  </button>
</template>
