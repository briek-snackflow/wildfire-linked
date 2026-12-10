import { useQuery } from '@pinia/colada'
import { defineStore, storeToRefs } from 'pinia'
import { computed } from 'vue'
import { filterQuery } from '@/helpers/filters'
import { fetchFireCases, fireListItems, type FireCaseCollection } from '@/lib/fireCases'
import { useFireFiltersStore } from '@/stores/fireFilters'
import type { FireListItem } from '@/types/fires'

const FIVE_MINUTES = 5 * 60 * 1000

// De branden voor de kaart.
// De filters van het filterpaneel gaan mee naar de backend: verandert er een, dan halen we opnieuw op.
export const useFireCasesStore = defineStore('fireCases', () => {
  const { filters } = storeToRefs(useFireFiltersStore())
  const query = computed(() => filterQuery(filters.value))

  const { data, status } = useQuery({
    key: () => ['fire-cases', query.value],
    query: () => fetchFireCases(query.value),
    staleTime: FIVE_MINUTES,
    // Tijdens het ophalen blijven de vorige branden staan, zo flikkert de kaart niet bij elke filter.
    placeholderData: (previous) => previous,
  })

  const fireCases = computed<FireCaseCollection | null>(() => data.value ?? null)
  const count = computed(() => fireCases.value?.features.length ?? 0)
  const fires = computed<FireListItem[]>(() =>
    fireCases.value ? fireListItems(fireCases.value, filters.value.sort) : [],
  )
  // De SPARQL-query achter de kaart, voor het blok "Toon SPARQL" in het filterpaneel.
  const sparql = computed(() => fireCases.value?.query ?? '')
  const isLoading = computed(() => status.value === 'pending')
  const hasError = computed(() => status.value === 'error')

  return { fireCases, fires, count, sparql, isLoading, hasError }
})
