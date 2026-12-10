<script setup lang="ts" generic="T extends string">
import { Check, ChevronDown } from '@lucide/vue'
import {
  SelectContent,
  SelectItem,
  SelectItemIndicator,
  SelectItemText,
  SelectPortal,
  SelectRoot,
  SelectTrigger,
  SelectValue,
  SelectViewport,
} from 'reka-ui'
import { computed, nextTick, ref, watch } from 'vue'
import { useInertApp } from '@/composables/useInertApp'
import type { SelectOption } from '@/types/filters'

defineOptions({ inheritAttrs: false })

const NONE = '__none__'

const model = defineModel<T>({ required: true })

const props = defineProps<{
  options: SelectOption<T>[]
}>()

const open = ref(false)
useInertApp(open)

watch(open, async (isOpen) => {
  if (!isOpen) return

  await nextTick()
  document
    .querySelectorAll('[data-reka-select-viewport]')
    .forEach((viewport) => viewport.parentElement?.querySelector(':scope > style')?.remove())
})

const chosenLabel = computed(
  () => props.options.find((option) => option.value === model.value)?.label ?? '',
)

const value = computed({
  get: () => (model.value === '' ? NONE : model.value),
  set: (next: string) => {
    model.value = (next === NONE ? '' : next) as T
  },
})
</script>

<template>
  <SelectRoot v-model="value" v-model:open="open">
    <SelectTrigger v-bind="$attrs" class="select">
      <SelectValue class="select_value">{{ chosenLabel }}</SelectValue>
      <ChevronDown class="select_icon" aria-hidden="true" />
    </SelectTrigger>

    <SelectPortal>
      <SelectContent class="select_content">
        <SelectViewport class="select_viewport">
          <SelectItem
            v-for="option in options"
            :key="option.value"
            :value="option.value || NONE"
            class="select_item"
          >
            <SelectItemText>{{ option.label }}</SelectItemText>
            <SelectItemIndicator class="select_check">
              <Check aria-hidden="true" />
            </SelectItemIndicator>
          </SelectItem>
        </SelectViewport>
      </SelectContent>
    </SelectPortal>
  </SelectRoot>
</template>

<style scoped lang="scss">
.select {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: spacing(2);
  width: 100%;
  padding: spacing(2) spacing(3);
  color: $color-text;
  text-align: left;
  background-color: $color-white;
  border: 0.0625rem solid $color-border-strong;
  border-radius: $radius-md;
  cursor: pointer;
  transition: border-color $transition-fast;
  @include text-style('small');

  &:hover,
  &[data-state='open'] {
    border-color: $color-text;
  }

  &_value {
    @include truncate;
  }

  &_icon {
    flex-shrink: 0;
    width: 1rem;
    height: 1rem;
    color: $color-text-muted;
    transition: transform $transition-fast;

    .select[data-state='open'] & {
      transform: rotate(180deg);
    }
  }

  &_viewport {
    padding: spacing(1);
    scrollbar-width: none;

    &::-webkit-scrollbar {
      display: none;
    }
  }

  &_item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: spacing(2);
    min-height: 2rem;
    padding: spacing(1) spacing(2);
    color: $color-text;
    border-radius: $radius-sm;
    cursor: pointer;
    outline: none;
    @include text-style('small');

    &[data-highlighted] {
      background-color: $color-surface;
    }

    &[data-state='checked'] {
      font-weight: $font-weight-bold;
    }
  }

  &_check {
    display: flex;
    color: $color-primary-dark;

    svg {
      width: 1rem;
      height: 1rem;
    }
  }
}
</style>

<style lang="scss">
.select_content {
  @include floating-panel;
  z-index: $z-popover;
  overflow: hidden;
}
</style>
