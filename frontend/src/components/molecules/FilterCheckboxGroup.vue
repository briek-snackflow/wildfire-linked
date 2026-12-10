<script setup lang="ts" generic="T extends string">
import { CheckboxGroupRoot } from 'reka-ui'
import BaseCheckbox from '@/components/atoms/BaseCheckbox.vue'
import type { SelectOption } from '@/types/filters'

const model = defineModel<T[]>({ required: true })

defineProps<{
  legend?: string
  options: SelectOption<T>[]
}>()
</script>

<template>
  <CheckboxGroupRoot
    v-model="model"
    :as="legend ? 'fieldset' : 'div'"
    class="checkbox-group"
    :roving-focus="false"
  >
    <legend v-if="legend" class="checkbox-group_legend">{{ legend }}</legend>
    <BaseCheckbox
      v-for="option in options"
      :key="option.value"
      :value="option.value"
      :label="option.label"
    />
  </CheckboxGroupRoot>
</template>

<style scoped lang="scss">
.checkbox-group {
  margin: 0;
  padding: 0;
  border: 0;

  &_legend {
    padding: 0;
    @include text-style('small');
  }
}
</style>
