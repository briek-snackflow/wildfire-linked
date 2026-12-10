import type { FireStatus, Region } from '@/types/filters'

// Wat GET /api/v1/fire-cases/{id} teruggeeft: één brand uit de linked data in de pod.
// Er staat alleen in wat echt in de data zit. Wat kan ontbreken, is null.

export interface Labels {
  label_nl: string
  label_fr: string
  label_de: string
  label_en: string
}

export interface FireCause extends Labels {
  id: string
  code: string
  // De hoofdgroep van de oorzaak, bv. Menselijk boven Sigaretten.
  parent?: (Labels & { id: string; code: string }) | null
}

// Een andere site die naar deze brand linkt en dat met een Webmention liet weten.
export interface FireMention {
  source: string
  title: string
  received_at: string
}

export interface PointGeometry {
  type: 'Point'
  // Eerst de lengtegraad, dan de breedtegraad (WGS84).
  coordinates: [number, number]
}

export interface FireDetail {
  id: number
  case_code: string
  // Het adres van de brand in de linked data.
  uri: string
  name: string
  detected_at: string
  ended_at: string | null
  year: number
  status: FireStatus
  area_ha: string | null
  location: PointGeometry
  municipality: {
    id: string
    name: string
    region: Region
    province: { id: string; name: string } | null
    wikidata: string | null
  }
  cause: FireCause | null
  vegetation: { id: string; name: string } | null
  mentions: FireMention[]
}
