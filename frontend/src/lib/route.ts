import { api } from '@/lib/api'

// De snelste brandweerpost en de route naar een brand (GET /api/v1/fire-cases/{id}/route).
// De backend vraagt het aan OSRM: eerst de rijtijd van alle posten (table), dan de weg (route).

export interface RouteCandidate {
  name: string
  // In seconden en meter. null als OSRM geen weg vond.
  duration: number | null
  distance: number | null
}

export interface FireRoute {
  station: { uri: string; name: string; coordinates: [number, number] }
  route: {
    duration: number
    distance: number
    geometry: { type: 'LineString'; coordinates: [number, number][] }
  }
  candidates: RouteCandidate[]
}

export async function fetchFireRoute(id: number): Promise<FireRoute> {
  const response = await api(`/fire-cases/${id}/route`)

  if (!response.ok) {
    throw new Error('De route kon niet berekend worden.')
  }

  return response.json()
}

// 1140 seconden wordt "19 min", 3900 wordt "1 u 5 min".
export function formatDuration(seconds: number | null): string {
  if (seconds === null) return 'geen route'

  const minutes = Math.round(seconds / 60)

  if (minutes < 60) return `${minutes} min`

  return `${Math.floor(minutes / 60)} u ${minutes % 60} min`
}

// 16234 meter wordt "16,2 km".
export function formatDistance(meters: number | null): string {
  if (meters === null) return ''

  return `${new Intl.NumberFormat('nl-BE', { maximumFractionDigits: 1 }).format(meters / 1000)} km`
}
