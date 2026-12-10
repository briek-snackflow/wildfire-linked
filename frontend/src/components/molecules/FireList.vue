<script setup lang="ts">
import { ChevronDown } from '@lucide/vue'
import {
  CollapsibleContent,
  CollapsibleRoot,
  CollapsibleTrigger,
  FieldLabel,
  FieldRoot,
} from 'reka-ui'
import { ref } from 'vue'
import { vDropEmptyAttrs } from '@/directives/dropEmptyAttrs'
import BaseSelect from '@/components/atoms/BaseSelect.vue'
import { SORT_OPTIONS, STATUS_OPTIONS } from '@/constants/filters'
import { caseCode } from '@/helpers/caseCode'
import { formatArea, formatDate } from '@/helpers/format'
import type { FireStatus, SortOption } from '@/types/filters'
import type { FireListItem } from '@/types/fires'

const sort = defineModel<SortOption>('sort', { required: true })

withDefaults(
  defineProps<{
    fires?: FireListItem[]
  }>(),
  {
    fires: () => [],
  },
)

const open = ref(false)

function statusLabel(status: FireStatus): string {
  return STATUS_OPTIONS.find((option) => option.value === status)?.label ?? status
}
</script>

<template>
  <CollapsibleRoot
    v-model:open="open"
    as="section"
    class="fire-list"
    :class="{ 'fire-list--open': open }"
    :unmount-on-hide="false"
  >
    <h2 class="fire-list_heading">
      <CollapsibleTrigger v-drop-empty-attrs="['aria-controls']" class="fire-list_toggle">
        <span>Branden</span>
        <span class="fire-list_total">{{ fires.length }}</span>
        <ChevronDown class="fire-list_chevron" aria-hidden="true" />
      </CollapsibleTrigger>
    </h2>

    <CollapsibleContent class="fire-list_body">
      <FieldRoot class="fire-list_sort">
        <FieldLabel>Sorteren op</FieldLabel>
        <BaseSelect v-model="sort" :options="SORT_OPTIONS" />
      </FieldRoot>

      <p v-if="fires.length === 0" class="fire-list_empty">Er zijn nog geen branden om te tonen.</p>

      <ul v-else class="fire-list_items" tabindex="0" aria-label="Gefilterde branden">
        <li v-for="fire in fires" :key="fire.id" class="fire-list_item">
          <span class="fire-list_main">
            <RouterLink :to="{ name: 'fire-detail', params: { code: caseCode(fire.id) } }">
              <strong>{{ fire.case_code }}</strong>
            </RouterLink>
            <span>{{ fire.municipality.name }}</span>
          </span>
          <span class="fire-list_meta">
            <span>{{ formatDate(fire.detected_at) }}</span>
            <span v-if="fire.area_ha !== null">{{ formatArea(fire.area_ha) }}</span>
            <span>{{ statusLabel(fire.status) }}</span>
          </span>
        </li>
      </ul>
    </CollapsibleContent>
  </CollapsibleRoot>
</template>

<style scoped lang="scss">
.fire-list {
  display: flex;
  flex-shrink: 0;
  flex-direction: column;
  border-top: 0.0625rem solid $color-border;

  &--open {
    flex-shrink: 1;
    height: 50%;
    min-height: 11.25rem;
  }

  &_heading {
    flex-shrink: 0;
    font-size: 0.875rem;
    font-weight: $font-weight-bold;
  }

  &_toggle {
    display: flex;
    align-items: center;
    gap: spacing(2);
    width: 100%;
    min-height: $control-size;
    padding: 0 spacing(4);
    color: $color-text;
    text-align: left;
    background: none;
    border: 0;

    &:hover {
      color: $color-primary-dark;
    }
  }

  &_total {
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

    transform: rotate(180deg);

    .fire-list_toggle[data-state='open'] & {
      transform: none;
    }
  }

  &_body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: spacing(3);
    min-height: 0;
    padding: 0 spacing(4) spacing(3);

    &[hidden] {
      display: none;
    }
  }

  &_sort {
    display: flex;
    flex-shrink: 0;
    flex-direction: column;
    gap: spacing(1);
    @include text-style('small');
  }

  &_empty {
    color: $color-text-muted;
    @include text-style('small');
  }

  &_items {
    flex: 1;
    min-height: 0;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    list-style: none;
  }

  &_item {
    display: flex;
    justify-content: space-between;
    gap: spacing(3);
    padding-block: spacing(2);
    border-top: 0.0625rem solid $color-border;
    @include text-style('small');
  }

  &_main,
  &_meta {
    display: flex;
    flex-direction: column;
  }

  &_meta {
    flex-shrink: 0;
    color: $color-text-muted;
    text-align: right;
  }
}
</style>
