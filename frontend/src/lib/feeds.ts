import { api } from '@/lib/api'

// De RSS-feeds (GET /api/v1/feeds). url is bv. /feeds/provincie/limburg.xml.
// De feeds zelf zijn XML-bestanden die de backend opnieuw schrijft als er een brand bijkomt.
export type FeedGroup = 'alle' | 'provincie' | 'gemeente' | 'vegetatie'

export interface Feed {
  group: FeedGroup
  title: string
  // De korte naam, bv. Genk.
  name: string
  // Enkel bij een gemeente: de provincie of het gewest waar ze in ligt.
  area: string | null
  url: string
}

export async function fetchFeeds(): Promise<Feed[]> {
  const response = await api('/feeds')

  if (!response.ok) {
    throw new Error('De lijst met feeds kon niet geladen worden.')
  }

  return (await response.json()).data
}

// De gemeentefeeds per provincie (of Brussel), allebei op naam gesorteerd.
export function feedsByArea(feeds: Feed[]): { area: string; feeds: Feed[] }[] {
  const areas = new Map<string, Feed[]>()

  for (const feed of feeds) {
    if (feed.group !== 'gemeente') continue

    const area = feed.area ?? 'Andere'
    areas.set(area, [...(areas.get(area) ?? []), feed])
  }

  return [...areas.entries()]
    .map(([area, list]) => ({
      area,
      feeds: [...list].sort((a, b) => a.name.localeCompare(b.name, 'nl')),
    }))
    .sort((a, b) => a.area.localeCompare(b.area, 'nl'))
}

// De filters van een eigen feed. Leeg betekent: niet filteren.
export interface CustomFeedFilters {
  region: string
  province: string
  municipality: string
  cause: string
  vegetation: string
  minArea: string
}

// De grootste oppervlakte die de backend aanneemt, in hectare.
export const MAX_FEED_AREA = 100000

// "2,5" of "2.5" naar een getal. Leeg of iets dat de backend zou weigeren geeft null.
export function parseFeedArea(value: string): number | null {
  const parsed = Number(value.trim().replace(',', '.'))

  return value.trim() !== '' && Number.isFinite(parsed) && parsed >= 0 && parsed <= MAX_FEED_AREA
    ? parsed
    : null
}

// Het adres van een eigen feed: de filters staan in de URL, er is geen account nodig.
// Bv. /feeds/eigen.xml?province=limburg&min_area=1 (zie RssController in de backend).
export function customFeedUrl(filters: CustomFeedFilters): string {
  const area = parseFeedArea(filters.minArea)
  const params = new URLSearchParams()

  // Een gemeente ligt al in één provincie, dan is de provincie erbij zetten overbodig.
  if (filters.municipality) {
    params.set('municipality', filters.municipality)
  } else if (filters.province) {
    params.set('province', filters.province)
  } else if (filters.region) {
    params.set('region', filters.region)
  }

  if (filters.cause) params.set('cause', filters.cause)
  if (filters.vegetation) params.set('vegetation', filters.vegetation)
  if (area !== null && area > 0) params.set('min_area', String(area))

  const query = params.toString()

  return query ? `/feeds/eigen.xml?${query}` : '/feeds/eigen.xml'
}
