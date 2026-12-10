import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { activeFilterCount, emptyFilters } from '@/helpers/filters'
import type { FireFilters } from '@/types/filters'

export const useFireFiltersStore = defineStore('fireFilters', () => {
  const filters = ref<FireFilters>(emptyFilters())
  const activeCount = computed(() => activeFilterCount(filters.value))

  function reset(): void {
    filters.value = emptyFilters()
  }

  return { filters, activeCount, reset }
})
