import { useQuery } from '@pinia/colada'
import { defineStore, storeToRefs } from 'pinia'
import { computed } from 'vue'
import {
  ALL_CAUSES,
  ALL_MUNICIPALITIES,
  ALL_PROVINCES,
  ALL_VEGETATIONS,
} from '@/constants/filters'
import { causeOptions as causeTree, fetchLookups } from '@/lib/lookups'
import { useFireFiltersStore } from '@/stores/fireFilters'
import type { SelectOption } from '@/types/filters'

const ONE_HOUR = 60 * 60 * 1000

// De keuzes in de keuzelijsten van het filterpaneel. Ze komen uit de API en veranderen zelden.
// Tot ze geladen zijn (of als het laden mislukt) staat er enkel "Alle ..." in elke lijst.
export const useLookupsStore = defineStore('lookups', () => {
  const { filters } = storeToRefs(useFireFiltersStore())

  const { data } = useQuery({
    key: ['lookups'],
    query: fetchLookups,
    staleTime: ONE_HOUR,
  })

  const provinceOptions = computed<SelectOption[]>(() => [
    { value: '', label: ALL_PROVINCES },
    ...(data.value?.provinces ?? []).map(({ id, name }) => ({ value: id, label: name })),
  ])

  // Gemeenten die passen bij het gekozen gewest en de gekozen provincie.
  const municipalityOptions = computed<SelectOption[]>(() => [
    { value: '', label: ALL_MUNICIPALITIES },
    ...(data.value?.municipalities ?? [])
      .filter(
        (municipality) =>
          (filters.value.regions.length === 0 ||
            filters.value.regions.includes(municipality.region)) &&
          (!filters.value.province || municipality.province_id === filters.value.province),
      )
      .map(({ id, name }) => ({ value: id, label: name })),
  ])

  const causeOptions = computed<SelectOption[]>(() => [
    { value: '', label: ALL_CAUSES },
    ...causeTree(data.value?.causes ?? []),
  ])

  const vegetationOptions = computed<SelectOption[]>(() => [
    { value: '', label: ALL_VEGETATIONS },
    ...(data.value?.vegetations ?? []).map(({ id, name }) => ({ value: id, label: name })),
  ])

  return { provinceOptions, municipalityOptions, causeOptions, vegetationOptions }
})
