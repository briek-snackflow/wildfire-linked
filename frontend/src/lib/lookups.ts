import { api } from '@/lib/api'
import type { Region } from '@/types/filters'

// De vaste lijsten voor de filters (GET /api/v1/lookups/*). De backend haalt ze met SPARQL uit de pod.
// Een id is het laatste stuk van de URI, bv. limburg voor https://wildfire.example/provincie/limburg.
export interface NamedLookup {
  id: string
  name: string
}

export interface MunicipalityLookup extends NamedLookup {
  region: Region
  province_id: string | null
}

// Een oorzaak uit de SKOS-lijst. parent_id is de bredere oorzaak (skos:broader).
export interface CauseLookup {
  id: string
  label: string
  parent_id: string | null
}

export interface Lookups {
  provinces: NamedLookup[]
  municipalities: MunicipalityLookup[]
  causes: CauseLookup[]
  vegetations: NamedLookup[]
}

async function fetchLookup<T>(name: string): Promise<T[]> {
  const response = await api(`/lookups/${name}`)

  if (!response.ok) {
    throw new Error('De keuzelijsten konden niet geladen worden.')
  }

  return (await response.json()).data
}

export async function fetchLookups(): Promise<Lookups> {
  const [provinces, municipalities, causes, vegetations] = await Promise.all([
    fetchLookup<NamedLookup>('provinces'),
    fetchLookup<MunicipalityLookup>('municipalities'),
    fetchLookup<CauseLookup>('causes'),
    fetchLookup<NamedLookup>('vegetations'),
  ])

  return { provinces, municipalities, causes, vegetations }
}

// De oorzaken als boom, in de volgorde van een keuzelijst: elke oorzaak met haar pad erin,
// bv. "Menselijk / Onvoorzichtigheid / Sigaret". Zo zie je meteen waar een oorzaak onder valt.
export function causeOptions(causes: CauseLookup[]): { value: string; label: string }[] {
  const byId = new Map(causes.map((cause) => [cause.id, cause]))

  function path(cause: CauseLookup): string[] {
    const parent = cause.parent_id ? byId.get(cause.parent_id) : undefined

    return parent ? [...path(parent), cause.label] : [cause.label]
  }

  return causes
    .map((cause) => ({ value: cause.id, label: path(cause).join(' / ') }))
    .sort((a, b) => a.label.localeCompare(b.label, 'nl'))
}
