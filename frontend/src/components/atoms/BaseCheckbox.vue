<script setup lang="ts">
import { Check } from '@lucide/vue'
import { CheckboxIndicator, CheckboxRoot, Label } from 'reka-ui'
import { useId } from 'vue'
import { focusById } from '@/helpers/focus'

const model = defineModel<boolean>()

defineProps<{
  label: string
  hint?: string
  value?: string
  disabled?: boolean
}>()

const id = useId()
</script>

<template>
  <div class="checkbox" :class="{ 'checkbox--disabled': disabled }">
    <CheckboxRoot :id="id" v-model="model" :value="value" class="checkbox_box" :disabled="disabled">
      <CheckboxIndicator class="checkbox_indicator">
        <Check aria-hidden="true" />
      </CheckboxIndicator>
    </CheckboxRoot>
    <Label :for="id" class="checkbox_text" @click="focusById(id)">
      {{ label }}
      <small v-if="hint" class="checkbox_hint">{{ hint }}</small>
    </Label>
  </div>
</template>

<style scoped lang="scss">
.checkbox {
  display: flex;
  align-items: flex-start;
  gap: spacing(2);
  padding-block: spacing(1);
  @include text-style('small');

  &--disabled {
    opacity: 0.6;
  }

  &_box {
    @include flex-center;
    flex-shrink: 0;
    width: 1.125rem;
    height: 1.125rem;
    margin-top: 0.0625rem;
    padding: 0;
    color: $color-white;
    background-color: $color-white;
    border: 0.125rem solid $color-border-strong;
    border-radius: $radius-sm;
    cursor: pointer;
    transition:
      background-color $transition-fast,
      border-color $transition-fast;

    &:hover:not(:disabled) {
      border-color: $color-primary;
    }

    &[data-state='checked'] {
      background-color: $color-primary;
      border-color: $color-primary;
    }

    &:disabled {
      cursor: not-allowed;
    }
  }

  &_indicator {
    @include flex-center;

    svg {
      width: 0.875rem;
      height: 0.875rem;
      stroke-width: 3;
    }
  }

  &_text {
    display: flex;
    flex-direction: column;
    cursor: pointer;

    .checkbox--disabled & {
      cursor: not-allowed;
    }
  }

  &_hint {
    color: $color-text-muted;
    font-size: 0.75rem;
  }
}
</style>
