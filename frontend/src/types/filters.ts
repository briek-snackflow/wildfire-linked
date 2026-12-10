export type Region = 'flanders' | 'wallonia' | 'brussels'
export type FireStatus = 'found' | 'registered' | 'complete'
export type Certainty = 'certain' | 'uncertain' | 'unknown'
export type QaStatus = 'ok' | 'unknown' | 'not_applicable'
export type PerimeterSource = 'bionamix' | 'hvz' | 'effis' | 'gpx' | 'unknown'

export type PeriodPreset = 'all' | 'last30' | 'last90' | 'thisYear' | 'lastYear' | 'year' | 'custom'

export type SortOption =
  | '-detected_at'
  | 'detected_at'
  | 'area_ha'
  | '-area_ha'
  | 'municipality'
  | '-municipality'
  | 'case_code'
  | '-case_code'

export interface FireFilters {
  sort: SortOption
  period: PeriodPreset
  year: string
  from: string
  to: string
  regions: Region[]
  province: string
  municipality: string
  cause: string
  vegetation: string
  minArea: string
  maxArea: string
}

export interface SelectOption<T extends string = string> {
  value: T
  label: string
}
