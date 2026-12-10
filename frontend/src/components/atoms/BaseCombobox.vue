<script setup lang="ts" generic="T extends string">
import { Check, ChevronDown } from '@lucide/vue'
import {
  ComboboxAnchor,
  ComboboxContent,
  ComboboxEmpty,
  ComboboxInput,
  ComboboxItem,
  ComboboxItemIndicator,
  ComboboxPortal,
  ComboboxRoot,
  ComboboxTrigger,
  ComboboxViewport,
  injectFieldRootContext,
} from 'reka-ui'
import { computed, nextTick, ref, watch } from 'vue'
import { vDropEmptyAttrs } from '@/directives/dropEmptyAttrs'
import type { SelectOption } from '@/types/filters'

const NONE = '__none__'

const field = injectFieldRootContext(null)

const model = defineModel<T>({ required: true })

const props = defineProps<{
  options: SelectOption<T>[]
  empty?: string
}>()

const open = ref(false)

watch(open, async (isOpen) => {
  if (!isOpen) return

  await nextTick()
  document.querySelectorAll('[data-reka-combobox-viewport]').forEach((viewport) => {
    viewport.parentElement?.querySelector(':scope > style')?.remove()
    viewport.closest('[position]')?.removeAttribute('position')
  })
})

const value = computed({
  get: () => (model.value === '' ? NONE : model.value),
  set: (next: string | undefined) => {
    model.value = (!next || next === NONE ? '' : next) as T
  },
})

function display(value: string): string {
  const option = props.options.find((item) => (item.value || NONE) === value)

  return option?.label ?? ''
}
</script>

<template>
  <ComboboxRoot
    v-model="value"
    v-model:open="open"
    class="combobox"
    open-on-click
    reset-search-term-on-blur
  >
    <ComboboxAnchor v-drop-empty-attrs.deep="['aria-controls']" class="combobox_anchor">
      <ComboboxInput
        :id="field?.fieldId.value"
        class="combobox_input"
        :aria-labelledby="field?.labelId.value"
        :display-value="display"
      />
      <ComboboxTrigger class="combobox_trigger" tabindex="-1" aria-label="Lijst tonen">
        <ChevronDown aria-hidden="true" />
      </ComboboxTrigger>
    </ComboboxAnchor>

    <ComboboxPortal>
      <ComboboxContent
        class="combobox_content"
        position="popper"
        :side-offset="4"
        :collision-padding="12"
      >
        <ComboboxViewport class="combobox_viewport">
          <ComboboxEmpty class="combobox_empty">{{ empty ?? 'Niets gevonden' }}</ComboboxEmpty>
          <ComboboxItem
            v-for="option in options"
            :key="option.value"
            :value="option.value || NONE"
            class="combobox_item"
          >
            <span>{{ option.label }}</span>
            <ComboboxItemIndicator class="combobox_check">
              <Check aria-hidden="true" />
            </ComboboxItemIndicator>
          </ComboboxItem>
        </ComboboxViewport>
      </ComboboxContent>
    </ComboboxPortal>
  </ComboboxRoot>
</template>

<style scoped lang="scss">
.combobox {
  &_anchor {
    display: flex;
    align-items: center;
    width: 100%;
    background-color: $color-white;
    border: 0.0625rem solid $color-border-strong;
    border-radius: $radius-md;
    transition: border-color $transition-fast;

    &:hover {
      border-color: $color-text;
    }

    &:focus-within {
      border-color: $color-text;
      @include focus-ring;
    }
  }

  &_input {
    flex: 1;
    min-width: 0;
    padding: spacing(2) spacing(3);
    color: $color-text;
    background: transparent;
    border: 0;
    border-radius: $radius-md;
    outline: none;
    @include text-style('small');
  }

  &_trigger {
    @include flex-center;
    flex-shrink: 0;
    width: 2rem;
    height: 2rem;
    padding: 0;
    color: $color-text-muted;
    background: none;
    border: 0;
    cursor: pointer;

    svg {
      width: 1rem;
      height: 1rem;
    }
  }
}
</style>

<style lang="scss">
.combobox_content {
  @include floating-panel;
  z-index: $z-popover;
  width: var(--reka-combobox-trigger-width);
  max-height: min(18rem, var(--reka-combobox-content-available-height));
  overflow: hidden;
}

.combobox_viewport {
  max-height: inherit;
  padding: spacing(1);
  overflow-y: auto;
}

.combobox_empty {
  padding: spacing(2);
  color: $color-text-muted;
  @include text-style('small');
}

.combobox_item {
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

.combobox_check {
  display: flex;
  color: $color-primary-dark;

  svg {
    width: 1rem;
    height: 1rem;
  }
}
</style>
