import { api } from '@/lib/api'

// Wat Wikidata over de gemeente van een brand weet (GET /api/v1/fire-cases/{id}/wikidata).
// De backend vraagt het met één SPARQL-query: de pod geeft de gemeente en haar owl:sameAs, en
// SERVICE haalt de rest bij Wikidata.

export interface MunicipalityFacts {
  uri: string
  municipality: string
  population: number
  area_km2: number | null
  mayor: string | null
  website: string | null
  image: string | null
}

export interface WikidataResponse {
  wikidata: MunicipalityFacts
  query: string
}

export class WikidataError extends Error {
  constructor(
    message: string,
    // 404: Wikidata weet niets over deze gemeente. 503: Wikidata antwoordt nu niet.
    public readonly status: number,
  ) {
    super(message)
  }
}

export async function fetchWikidata(id: number): Promise<WikidataResponse> {
  const response = await api(`/fire-cases/${id}/wikidata`)

  if (!response.ok) {
    const body = await response.json().catch(() => ({}))
    throw new WikidataError(body.message ?? 'Wikidata kon niet gevraagd worden.', response.status)
  }

  return response.json()
}

const numbers = new Intl.NumberFormat('nl-BE', { maximumFractionDigits: 1 })

// De rijen voor de lijst op de pagina. Wat Wikidata niet weet, laten we weg.
export function municipalityFacts(facts: MunicipalityFacts): [string, string][] {
  const rows: [string, string][] = [['Inwoners', numbers.format(facts.population)]]

  if (facts.area_km2) {
    rows.push(['Oppervlakte', `${numbers.format(facts.area_km2)} km²`])
    // Niet uit Wikidata zelf: we rekenen het uit met de twee waarden hierboven.
    rows.push(['Inwoners per km²', numbers.format(Math.round(facts.population / facts.area_km2))])
  }

  if (facts.mayor) rows.push(['Burgemeester', facts.mayor])

  return rows
}

// P18 in Wikidata is een adres als http://commons.wikimedia.org/wiki/Special:FilePath/Kerk.jpg.
// Met ?width vraag je een kleinere versie, zodat de pagina geen foto van 5 MB laadt.
export function thumbnail(image: string, width = 640): string {
  return `${image.replace(/^http:/, 'https:')}?width=${width}`
}

// De pagina van de foto op Wikimedia Commons, met de maker en de licentie.
export function imagePage(image: string): string {
  const file = image.split('/Special:FilePath/')[1] ?? ''

  return `https://commons.wikimedia.org/wiki/File:${file}`
}

// De naam van het bestand, leesbaar: "Eksel - Sint-Trudokerk".
export function imageName(image: string): string {
  const file = decodeURIComponent(image.split('/Special:FilePath/')[1] ?? '')

  return file.replace(/\.[a-z]+$/i, '').replace(/_/g, ' ')
}
