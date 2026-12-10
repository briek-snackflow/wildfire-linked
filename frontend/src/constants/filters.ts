import type {
  Certainty,
  FireStatus,
  PerimeterSource,
  PeriodPreset,
  QaStatus,
  Region,
  SelectOption,
  SortOption,
} from '@/types/filters'

// Standaard alle branden: met "laatste 30 dagen" is de kaart buiten het brandseizoen leeg.
export const DEFAULT_PERIOD: PeriodPreset = 'all'
export const DEFAULT_SORT: SortOption = '-detected_at'

export const SORT_OPTIONS: SelectOption<SortOption>[] = [
  { value: '-detected_at', label: 'Nieuwste eerst' },
  { value: 'detected_at', label: 'Oudste eerst' },
  { value: '-area_ha', label: 'Grootste oppervlakte' },
  { value: 'area_ha', label: 'Kleinste oppervlakte' },
  { value: 'municipality', label: 'Gemeente (A-Z)' },
  { value: '-municipality', label: 'Gemeente (Z-A)' },
  { value: 'case_code', label: 'Dossiercode (oplopend)' },
  { value: '-case_code', label: 'Dossiercode (aflopend)' },
]

export const PERIOD_OPTIONS: SelectOption<PeriodPreset>[] = [
  { value: 'all', label: 'Alle periodes' },
  { value: 'last30', label: 'Laatste 30 dagen' },
  { value: 'last90', label: 'Laatste 90 dagen' },
  { value: 'thisYear', label: 'Dit jaar' },
  { value: 'lastYear', label: 'Vorig jaar' },
  { value: 'year', label: 'Een bepaald jaar' },
  { value: 'custom', label: 'Zelf gekozen' },
]

export const REGION_OPTIONS: SelectOption<Region>[] = [
  { value: 'flanders', label: 'Vlaanderen' },
  { value: 'wallonia', label: 'Wallonië' },
  { value: 'brussels', label: 'Brussel' },
]

// De eerste keuze van een keuzelijst: niet filteren. De rest van de lijst komt uit de API
// (zie stores/lookups.ts).
export const ALL_PROVINCES = 'Alle provincies'
export const ALL_MUNICIPALITIES = 'Alle gemeenten'
export const ALL_CAUSES = 'Alle oorzaken'
export const ALL_VEGETATIONS = 'Alle vegetatie'

// De kleur van het vlammetje. In de data is er geen status, de backend leidt hem af uit schema:endDate:
// met een einde is de brand geblust (complete), zonder is het einde niet gekend (registered).
// found komt niet voor, maar blijft in de lijst omdat de vlammetjes er een kleur voor hebben.
export const STATUS_OPTIONS: SelectOption<FireStatus>[] = [
  { value: 'found', label: 'Te bevestigen' },
  { value: 'registered', label: 'Einde onbekend' },
  { value: 'complete', label: 'Geblust' },
]

export const CERTAINTY_OPTIONS: SelectOption<Certainty>[] = [
  { value: 'certain', label: 'Zeker' },
  { value: 'uncertain', label: 'Onzeker' },
  { value: 'unknown', label: 'Onbekend' },
]

// Schade aan infrastructuur is ja/nee (#148). Een select werkt met tekst, dus 'yes' en 'no'.
export const YES_NO_OPTIONS: SelectOption<'yes' | 'no'>[] = [
  { value: 'yes', label: 'Ja' },
  { value: 'no', label: 'Nee' },
]

export const PERIMETER_SOURCE_OPTIONS: SelectOption<PerimeterSource>[] = [
  { value: 'bionamix', label: 'Bionamix' },
  { value: 'hvz', label: 'Hulpverleningszone' },
  { value: 'effis', label: 'EFFIS' },
  { value: 'gpx', label: 'GPX van de overheid' },
  { value: 'unknown', label: 'Onbekend' },
]

export const QA_OPTIONS: SelectOption<QaStatus>[] = [
  { value: 'ok', label: 'In orde' },
  { value: 'unknown', label: 'Onbekend' },
  { value: 'not_applicable', label: 'Niet van toepassing' },
]
