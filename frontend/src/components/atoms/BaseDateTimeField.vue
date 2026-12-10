<script setup lang="ts">
import type { DateValue } from '@internationalized/date'
import { DateFieldInput, DateFieldRoot, injectFieldRootContext } from 'reka-ui'

const model = defineModel<DateValue | undefined>({ required: true })

defineProps<{
  invalid?: boolean
}>()

const field = injectFieldRootContext(null)
</script>

<template>
  <DateFieldRoot
    v-slot="{ segments }"
    v-model="model"
    :aria-labelledby="field?.labelId.value"
    :aria-invalid="invalid || undefined"
    class="datetime"
    :class="{ 'datetime--invalid': invalid }"
    granularity="minute"
    :hour-cycle="24"
    locale="nl-BE"
  >
    <DateFieldInput
      v-for="(item, index) in segments"
      :key="index"
      :part="item.part"
      :class="item.part === 'literal' ? 'datetime_literal' : 'datetime_segment'"
      >{{ item.value }}</DateFieldInput
    >
  </DateFieldRoot>
</template>

<style scoped lang="scss">
.datetime {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  min-height: 2.5rem;
  padding: spacing(1) spacing(2);
  color: $color-text;
  background-color: $color-white;
  border: 0.0625rem solid $color-border-strong;
  border-radius: $radius-md;
  @include text-style('small');
  font-variant-numeric: tabular-nums;

  &:hover {
    border-color: $color-text;
  }

  &:focus-within {
    border-color: $color-text;
  }

  &--invalid {
    border-color: $color-danger;
  }

  &_literal {
    padding-inline: 0.0625rem;
    color: $color-text-muted;
  }

  &_segment {
    padding: 0.125rem 0.1875rem;
    border-radius: $radius-sm;
    outline: none;

    &[aria-valuetext='Empty'],
    &[data-placeholder] {
      color: $color-text-muted;
    }

    &:focus {
      color: $color-white;
      background-color: $color-primary-dark;
    }
  }
}
</style>
