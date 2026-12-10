<script setup lang="ts" generic="T extends string">
import { RadioGroupIndicator, RadioGroupItem, RadioGroupRoot } from 'reka-ui'
import { useId } from 'vue'
import { vDropEmptyAttrs } from '@/directives/dropEmptyAttrs'
import { focusById } from '@/helpers/focus'

const model = defineModel<T>({ required: true })

defineProps<{
  label: string
  options: { value: T; label: string; hint?: string }[]
}>()

const id = useId()
</script>

<template>
  <div v-drop-empty-attrs.deep="['required']" class="radio-group">
    <span :id="`${id}-label`" class="radio-group_label">{{ label }}</span>
    <RadioGroupRoot v-model="model" class="radio-group_options" :aria-labelledby="`${id}-label`">
      <div v-for="option in options" :key="option.value" class="radio-group_option">
        <RadioGroupItem
          :id="`${id}-${option.value}`"
          :value="option.value"
          class="radio-group_item"
        >
          <RadioGroupIndicator class="radio-group_indicator" />
        </RadioGroupItem>
        <label
          :for="`${id}-${option.value}`"
          class="radio-group_text"
          @click="focusById(`${id}-${option.value}`)"
        >
          {{ option.label }}
          <small v-if="option.hint" class="radio-group_hint">{{ option.hint }}</small>
        </label>
      </div>
    </RadioGroupRoot>
  </div>
</template>

<style scoped lang="scss">
.radio-group {
  display: flex;
  flex-direction: column;

  &_label {
    margin-bottom: spacing(1);
    color: $color-text-muted;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }

  &_option {
    display: flex;
    align-items: flex-start;
    gap: spacing(2);
    padding-block: spacing(1);
    @include text-style('small');
  }

  &_item {
    @include flex-center;
    flex-shrink: 0;
    width: 1.125rem;
    height: 1.125rem;
    margin-top: 0.0625rem;
    padding: 0;
    background-color: $color-white;
    border: 0.125rem solid $color-border-strong;
    border-radius: 50%;
    cursor: pointer;
    transition: border-color $transition-fast;

    &:hover,
    &[data-state='checked'] {
      border-color: $color-primary;
    }
  }

  &_indicator {
    width: 0.5rem;
    height: 0.5rem;
    background-color: $color-primary;
    border-radius: 50%;
  }

  &_text {
    display: flex;
    flex-direction: column;
    cursor: pointer;
  }

  &_hint {
    color: $color-text-muted;
    font-size: 0.75rem;
  }
}
</style>
