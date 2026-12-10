<script setup lang="ts">
import { SwitchRoot, SwitchThumb } from 'reka-ui'
import { useId } from 'vue'
import { focusById } from '@/helpers/focus'

const model = defineModel<boolean>({ required: true })

defineProps<{
  label: string
  name?: string
  disabled?: boolean
}>()

const id = useId()
</script>

<template>
  <div class="switch" :class="{ 'switch--disabled': disabled }">
    <SwitchRoot :id="id" v-model="model" :name="name" :disabled="disabled" class="switch_track">
      <SwitchThumb class="switch_thumb" />
    </SwitchRoot>
    <label :for="id" class="switch_label" @click="focusById(id)">{{ label }}</label>
  </div>
</template>

<style scoped lang="scss">
.switch {
  display: flex;
  align-items: center;
  gap: spacing(3);

  &--disabled {
    opacity: 0.6;
  }

  &_track {
    display: flex;
    align-items: center;
    flex-shrink: 0;
    width: 2.75rem;
    height: 1.5rem;
    padding: 0.125rem;
    background-color: $color-border-strong;
    border: 0;
    border-radius: $radius-pill;
    cursor: pointer;
    transition: background-color $transition-fast;

    &[data-state='checked'] {
      background-color: $color-primary;
    }

    &:disabled {
      cursor: not-allowed;
    }
  }

  &_thumb {
    display: block;
    width: 1.25rem;
    height: 1.25rem;
    background-color: $color-white;
    border-radius: 50%;
    transition: transform $transition-fast;

    &[data-state='checked'] {
      transform: translateX(1.25rem);
    }
  }

  &_label {
    cursor: pointer;

    .switch--disabled & {
      cursor: not-allowed;
    }
  }
}
</style>
