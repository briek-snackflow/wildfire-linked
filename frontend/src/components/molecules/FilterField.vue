<script setup lang="ts">
import { FieldLabel, FieldRoot, VisuallyHidden } from 'reka-ui'

defineProps<{
  label: string
  hideLabel?: boolean
}>()
</script>

<template>
  <FieldRoot class="filter-field">
    <VisuallyHidden v-if="hideLabel" as-child>
      <FieldLabel>{{ label }}</FieldLabel>
    </VisuallyHidden>
    <FieldLabel v-else>{{ label }}</FieldLabel>
    <slot />
  </FieldRoot>
</template>

<style scoped lang="scss">
.filter-field {
  display: flex;
  flex-direction: column;
  gap: spacing(1);
  @include text-style('small');
}
</style>
