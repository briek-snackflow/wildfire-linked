import type { BaseLayerName, HeatmapStop, LayerOption, MapOverlays, OverlayName } from '@/types/map'

export const BELGIUM_CENTER: [number, number] = [4.47, 50.5]
export const DEFAULT_ZOOM = 8
export const MIN_ZOOM = 7
export const MAX_ZOOM = 18
export const LOCATION_ZOOM = 13
export const FIRE_ZOOM = 16
export const FIRE_PADDING = 48
export const ANIMATION_DURATION = 300
export const PAN_STEP = 128
// Branden die op de kaart minder dan zoveel pixels van elkaar liggen, worden samen één cluster.
export const CLUSTER_DISTANCE = 25
// Verder ingezoomd dan dit zoomniveau clusteren we niet meer, zodat elke brand apart te zien is.
// Niet hoger dan FIRE_ZOOM, anders blijft een brand die je in de lijst kiest soms in een cluster.
export const CLUSTER_MAX_ZOOM = 15
// Ruimte in pixels rond de branden als de kaart op een cluster inzoomt.
export const CLUSTER_PADDING = 32

export const DEFAULT_BASE_LAYER: BaseLayerName = 'canvas'
export const DEFAULT_OVERLAYS: MapOverlays = { placeNames: true, relief: false, heatmap: false }

export const BASE_LAYER_OPTIONS: LayerOption<BaseLayerName>[] = [
  { value: 'canvas', label: 'Grijs', hint: 'Rustig en lichtgrijs' },
  { value: 'satellite', label: 'Satelliet', hint: 'Luchtfoto’s van Esri' },
  { value: 'osm', label: 'OpenStreetMap', hint: 'Wegen en namen' },
]

export const OVERLAY_OPTIONS: LayerOption<OverlayName>[] = [
  { value: 'placeNames', label: 'Plaatsnamen', hint: 'Alleen op satelliet' },
  { value: 'relief', label: 'Reliëf', hint: 'Hellingen en dalen' },
  { value: 'heatmap', label: 'Heatmap visualisatie', hint: 'Waar de meeste branden liggen' },
]

// Radius en blur in pixels, gewicht van 0 tot 1 per brand. Tussen twee stappen verandert de heatmap
// vloeiend met het zoomniveau. Branden die overlappen tellen op: hoe hoger de som, hoe roder en
// donkerder (zie HEATMAP_GRADIENT).
// Uitgezoomd telt elke brand zwaar en liggen de branden van een streek op elkaar: daar wordt het
// donkerrood. Hoe verder je inzoomt, hoe minder elke brand telt en hoe verder de branden uit elkaar
// liggen, tot een losse brand geel is.
export const HEATMAP_ZOOM_STOPS: HeatmapStop[] = [
  { zoom: MIN_ZOOM, radius: 10, blur: 16, weight: 0.5 },
  { zoom: 10, radius: 14, blur: 20, weight: 0.4 },
  { zoom: 13, radius: 20, blur: 24, weight: 0.3 },
  { zoom: 16, radius: 28, blur: 30, weight: 0.22 },
  { zoom: MAX_ZOOM, radius: 36, blur: 36, weight: 0.18 },
]

// Van weinig naar veel branden: lichtgeel, geel, oranje, rood, donkerrood en bijna zwart-rood.
// De kleuren staan op gelijke afstand: bij een som van 0, 0,2, 0,4, 0,6, 0,8 en 1.
export const HEATMAP_GRADIENT = ['#fef9c3', '#fde047', '#f97316', '#dc2626', '#991b1b', '#450a0a']
export const HEATMAP_OPACITY = 0.85

export const LOCATION_OPTIONS: PositionOptions = {
  enableHighAccuracy: true,
  timeout: 15_000,
  maximumAge: 10_000,
}

export const LOCATION_ERRORS: Record<number, string> = {
  1: 'Je gaf geen toestemming om je locatie te gebruiken. Dat kan je aanpassen in de instellingen van je browser.',
  2: 'Je locatie kon niet bepaald worden.',
  3: 'Het duurde te lang om je locatie te bepalen. Probeer het opnieuw.',
}

export const LOCATION_UNSUPPORTED = 'Je browser kan je locatie niet bepalen.'

export const COMPACT_MAP_QUERY = '(max-width: 30rem), (max-height: 30rem)'
