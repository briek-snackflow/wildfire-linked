<script setup lang="ts">
import { ChevronDown } from '@lucide/vue'
import {
  AccordionContent,
  AccordionHeader,
  AccordionItem,
  AccordionTrigger,
  VisuallyHidden,
} from 'reka-ui'
import { vDropEmptyAttrs } from '@/directives/dropEmptyAttrs'

withDefaults(
  defineProps<{
    value: string
    title: string
    active?: number
    fieldset?: boolean
  }>(),
  {
    active: 0,
    fieldset: true,
  },
)
</script>

<template>
  <AccordionItem :value="value" as="section" class="filter-group">
    <AccordionHeader as="h3" class="filter-group_heading">
      <AccordionTrigger v-drop-empty-attrs="['aria-controls']" class="filter-group_toggle">
        <span>{{ title }}</span>
        <span v-if="active" class="filter-group_count">
          {{ active }}<VisuallyHidden> actief</VisuallyHidden>
        </span>
        <ChevronDown class="filter-group_chevron" aria-hidden="true" />
      </AccordionTrigger>
    </AccordionHeader>

    <AccordionContent>
      <fieldset v-if="fieldset" class="filter-group_body">
        <VisuallyHidden as="legend">{{ title }}</VisuallyHidden>
        <slot />
      </fieldset>
      <div v-else class="filter-group_body">
        <slot />
      </div>
    </AccordionContent>
  </AccordionItem>
</template>

<style scoped lang="scss">
.filter-group {
  border-top: 0.0625rem solid $color-border;

  &_heading {
    font-size: 0.875rem;
    font-weight: $font-weight-bold;
  }

  &_toggle {
    display: flex;
    align-items: center;
    gap: spacing(2);
    width: 100%;
    min-height: $control-size;
    padding: 0;
    color: $color-text;
    text-align: left;
    background: none;
    border: 0;

    &:hover {
      color: $color-primary-dark;
    }
  }

  &_count {
    @include flex-center;
    min-width: 1.25rem;
    height: 1.25rem;
    padding-inline: spacing(1);
    color: $color-primary-dark;
    font-size: 0.75rem;
    background-color: $color-primary-light;
    border-radius: $radius-pill;
  }

  &_chevron {
    width: 1.125rem;
    height: 1.125rem;
    margin-left: auto;
    color: $color-text-muted;
    transition: transform $transition-fast;

    .filter-group_toggle[data-state='open'] & {
      transform: rotate(180deg);
    }
  }

  &_body {
    display: flex;
    flex-direction: column;
    gap: spacing(3);
    margin: 0;
    padding: 0 0 spacing(4);
    border: 0;
  }
}
</style>
