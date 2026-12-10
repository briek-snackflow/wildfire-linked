<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue'
import {
  PaginationEllipsis,
  PaginationList,
  PaginationListItem,
  PaginationNext,
  PaginationPrev,
  PaginationRoot,
} from 'reka-ui'

const page = defineModel<number>('page', { required: true })

withDefaults(
  defineProps<{
    total: number
    perPage: number
    label?: string
  }>(),
  {
    label: "Pagina's",
  },
)
</script>

<template>
  <PaginationRoot
    v-if="total > perPage"
    v-model:page="page"
    :total="total"
    :items-per-page="perPage"
    :sibling-count="1"
    show-edges
    as="nav"
    :aria-label="label"
    class="pagination"
  >
    <PaginationList v-slot="{ items }" class="pagination_list">
      <PaginationPrev class="pagination_button" aria-label="Vorige pagina">
        <ChevronLeft aria-hidden="true" />
      </PaginationPrev>
      <template v-for="(item, index) in items" :key="index">
        <PaginationListItem
          v-if="item.type === 'page'"
          :value="item.value"
          class="pagination_button"
          :aria-label="`Pagina ${item.value}`"
        >
          {{ item.value }}
        </PaginationListItem>
        <PaginationEllipsis v-else :index="index" class="pagination_ellipsis">…</PaginationEllipsis>
      </template>
      <PaginationNext class="pagination_button" aria-label="Volgende pagina">
        <ChevronRight aria-hidden="true" />
      </PaginationNext>
    </PaginationList>
  </PaginationRoot>
</template>

<style scoped lang="scss">
.pagination {
  &_list {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: center;
    gap: spacing(1);
  }

  &_button {
    @include flex-center;
    min-width: 2.75rem;
    height: 2.75rem;
    padding-inline: spacing(2);
    color: $color-text;
    font: inherit;
    font-weight: $font-weight-medium;
    background-color: $color-white;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;
    cursor: pointer;

    &:hover:not(:disabled) {
      border-color: $color-text;
    }

    &:focus-visible {
      @include focus-ring;
    }

    &[data-selected] {
      color: $color-white;
      background-color: $color-primary;
      border-color: $color-primary;
    }

    &:disabled {
      opacity: 0.4;
      cursor: not-allowed;
    }

    svg {
      width: 1.125rem;
      height: 1.125rem;
    }
  }

  &_ellipsis {
    @include flex-center;
    min-width: 2rem;
    color: $color-text-muted;
  }
}
</style>
