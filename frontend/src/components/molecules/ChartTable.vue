<script setup lang="ts">
import { ChevronDown } from '@lucide/vue'
import { CollapsibleContent, CollapsibleRoot, CollapsibleTrigger } from 'reka-ui'
import { ref } from 'vue'
import { vDropEmptyAttrs } from '@/directives/dropEmptyAttrs'

defineProps<{
  caption: string
}>()

const open = ref(false)
</script>

<template>
  <CollapsibleRoot v-model:open="open" class="chart-table">
    <CollapsibleTrigger v-drop-empty-attrs="['aria-controls']" class="chart-table_toggle">
      {{ open ? 'Verberg de tabel' : 'Toon als tabel' }}
      <ChevronDown class="chart-table_chevron" aria-hidden="true" />
    </CollapsibleTrigger>
    <CollapsibleContent class="chart-table_content">
      <div class="chart-table_scroll" tabindex="0" role="region" :aria-label="caption">
        <table>
          <caption class="chart-table_caption">
            {{
              caption
            }}
          </caption>
          <slot />
        </table>
      </div>
    </CollapsibleContent>
  </CollapsibleRoot>
</template>

<style scoped lang="scss">
.chart-table {
  &_toggle {
    display: inline-flex;
    align-items: center;
    gap: spacing(1);
    min-height: 2.75rem;
    padding: 0;
    color: $color-primary-dark;
    background: none;
    border: 0;
    cursor: pointer;
    @include text-style('small');
    font-weight: $font-weight-bold;

    &:hover {
      text-decoration: underline;
    }

    &:focus-visible {
      @include focus-ring;
    }
  }

  &_chevron {
    width: 1rem;
    height: 1rem;
    transition: transform $transition-fast;

    .chart-table_toggle[data-state='open'] & {
      transform: rotate(180deg);
    }
  }

  &_scroll {
    max-height: 18rem;
    overflow: auto;

    &:focus-visible {
      @include focus-ring;
    }
  }

  &_caption {
    @include visually-hidden;
  }

  table {
    width: 100%;
    border-collapse: collapse;
    @include text-style('small');
  }

  :deep(th),
  :deep(td) {
    padding: spacing(2);
    text-align: left;
    border-bottom: 0.0625rem solid $color-border;
  }

  :deep(th) {
    position: sticky;
    top: 0;
    color: $color-text-muted;
    font-weight: $font-weight-bold;
    background-color: $color-white;
  }

  :deep(.is-current td) {
    font-weight: $font-weight-bold;
    background-color: $color-primary-light;
  }

  :deep(.is-number) {
    text-align: right;
  }
}
</style>
