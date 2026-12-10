import { DEFAULT_PERIOD, DEFAULT_SORT } from '@/constants/filters'
import type { FireFilters } from '@/types/filters'

const DAY = 24 * 60 * 60 * 1000

export function emptyFilters(): FireFilters {
  return {
    sort: DEFAULT_SORT,
    period: DEFAULT_PERIOD,
    year: '',
    from: '',
    to: '',
    regions: [],
    province: '',
    municipality: '',
    cause: '',
    vegetation: '',
    minArea: '',
    maxArea: '',
  }
}

export function activeFilterCount(filters: FireFilters): number {
  return [
    filters.period !== DEFAULT_PERIOD,
    filters.regions.length > 0,
    filters.province !== '',
    filters.municipality !== '',
    filters.cause !== '',
    filters.vegetation !== '',
    filters.minArea !== '' || filters.maxArea !== '',
  ].filter(Boolean).length
}

// Bv. "2026-07-14", in de tijd van de gebruiker.
function isoDate(date: Date): string {
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${date.getFullYear()}-${month}-${day}`
}

// Een getal uit een tekstveld, met een komma of een punt. Leeg of geen getal: geen filter.
function decimal(value: string): string | null {
  const number = Number(value.trim().replace(',', '.'))

  return value.trim() !== '' && Number.isFinite(number) && number >= 0 ? String(number) : null
}

function periodParams(filters: FireFilters, today: Date): [string, string][] {
  switch (filters.period) {
    case 'last30':
      return [['from', isoDate(new Date(today.getTime() - 30 * DAY))]]
    case 'last90':
      return [['from', isoDate(new Date(today.getTime() - 90 * DAY))]]
    case 'thisYear':
      return [['year', String(today.getFullYear())]]
    case 'lastYear':
      return [['year', String(today.getFullYear() - 1)]]
    case 'year':
      return /^\d{4}$/.test(filters.year) ? [['year', filters.year]] : []
    case 'custom':
      return [
        ...(filters.from ? [['from', filters.from] as [string, string]] : []),
        ...(filters.to ? [['to', filters.to] as [string, string]] : []),
      ]
    default:
      return []
  }
}

// De filters als query-string voor GET /fire-cases/geojson, bv. "?from=2026-06-14&region[]=flanders".
// De backend maakt er een SPARQL-query van. Provincie, gemeente, oorzaak en vegetatie zijn het laatste stuk van
// hun URI, bv. limburg voor https://wildfire.example/provincie/limburg.
// De sortering zit er niet in: die verbergt geen branden en gebeurt in de lijst zelf.
export function filterQuery(filters: FireFilters, today = new Date()): string {
  const params = new URLSearchParams(periodParams(filters, today))
  const minArea = decimal(filters.minArea)
  const maxArea = decimal(filters.maxArea)

  for (const region of filters.regions) params.append('region[]', region)

  if (filters.province) params.set('province', filters.province)
  if (filters.municipality) params.set('municipality', filters.municipality)
  if (filters.cause) params.set('cause', filters.cause)
  if (filters.vegetation) params.set('vegetation', filters.vegetation)
  if (minArea) params.set('min_area', minArea)
  if (maxArea) params.set('max_area', maxArea)

  const query = params.toString()

  return query ? `?${query}` : ''
}
