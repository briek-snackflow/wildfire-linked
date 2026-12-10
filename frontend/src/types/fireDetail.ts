import type { Certainty, FireStatus, PerimeterSource, QaStatus, Region } from '@/types/filters'

// Wat GET /api/v1/fire-cases/{id} teruggeeft. Het formaat komt uit het teamproject. Wat niet in de
// linked data zit (zone, schade, kenmerken, perimeters, ...) is leeg of null.

export interface Labels {
  label_nl: string
  label_fr: string
  label_de: string
  label_en: string
}

export interface FireCharacteristic extends Labels {
  id: number
  code: string
  category: Labels & { id: number; code: string; allows_multiple?: boolean }
}

export interface FireCause extends Labels {
  id: string
  code: string
  parent?: (Labels & { id: string; code: string }) | null
}

export interface FireAssessment {
  started_at: string | null
  start_time_known?: boolean
  ended_at: string | null
  end_time_known?: boolean
  characteristics_status?: 'assessed' | 'unknown'
  // Ja/nee, null = onbekend (#148)
  infrastructure_damage: boolean | null
  scorch_height_m: string | null
  cause_certainty: Certainty | null
  registered_on?: string | null
  cause: FireCause | null
  // Enkel met token.
  observations?: string | null
  registrars?: { id: number; name: string; position: number }[]
}

export interface FireSource {
  id: number
  published_on: string | null
  source_type: (Labels & { code: string }) | null
  // Enkel met token.
  title?: string | null
  url?: string | null
}

export interface PointGeometry {
  type: 'Point'
  coordinates: [number, number]
}

export interface MultiPolygonGeometry {
  type: 'MultiPolygon'
  coordinates: [number, number][][][]
}

export interface FirePerimeter {
  id: number
  source: PerimeterSource
  perimeter?: MultiPolygonGeometry | null
  centroid?: PointGeometry | null
  area_ha: string | null
  qa_status: QaStatus
  is_current: boolean
  is_too_small: boolean
  created_at: string
}

export interface FirePhoto {
  id: number
  path: string
  caption: string | null
}

export interface FireLocation {
  exact_location: PointGeometry
  location_qa_status: QaStatus
  ignition_point: PointGeometry | null
  ignition_certainty: Certainty
}

export interface FireDetail {
  id: number
  case_code: string
  country?: string
  detected_at: string
  year: number
  status: FireStatus
  is_management_fire: boolean
  municipality: {
    id: string
    nis_code?: string
    name: string
    region: Region
    province: { id: string; name: string } | null
    emergency_zone: { id: number; name: string } | null
  }
  assessment: FireAssessment | null
  characteristics: FireCharacteristic[]
  sources: FireSource[]
  // Enkel voor gasten.
  public_area?: { center: PointGeometry; radius_m: number; generated_at?: string } | null
  // Enkel met token.
  location?: FireLocation | null
  perimeters?: FirePerimeter[]
  photos?: FirePhoto[]
}
