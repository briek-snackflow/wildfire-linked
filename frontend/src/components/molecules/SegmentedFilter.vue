<script setup lang="ts" generic="T extends string">
import { ToggleGroupItem, ToggleGroupRoot } from 'reka-ui'
import { computed } from 'vue'
import type { SelectOption } from '@/types/filters'

const model = defineModel<T>({ required: true })

defineProps<{
  label: string
  options: SelectOption<T>[]
}>()

const value = computed({
  get: () => model.value,
  set: (next: T | undefined) => {
    if (next) model.value = next
  },
})
</script>

<template>
  <ToggleGroupRoot v-model="value" type="single" class="segments" :aria-label="label">
    <ToggleGroupItem
      v-for="option in options"
      :key="option.value"
      :value="option.value"
      class="segments_item"
    >
      {{ option.label }}
    </ToggleGroupItem>
  </ToggleGroupRoot>
</template>

<style scoped lang="scss">
.segments {
  display: inline-flex;
  flex-wrap: wrap;
  align-self: flex-start;
  gap: spacing(1);
  padding: spacing(1);
  background-color: $color-surface;
  border-radius: $radius-md;

  &_item {
    min-height: 2.75rem;
    padding: spacing(2) spacing(3);
    color: $color-text-muted;
    font: inherit;
    background: none;
    border: 0;
    border-radius: $radius-sm;
    cursor: pointer;
    @include text-style('small');
    font-weight: $font-weight-bold;

    &:hover {
      color: $color-text;
    }

    &[data-state='on'] {
      color: $color-text;
      background-color: $color-white;
      box-shadow: $shadow-sm;
    }

    &:focus-visible {
      @include focus-ring;
    }
  }
}
</style>
