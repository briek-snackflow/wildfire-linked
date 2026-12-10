export type BaseLayerName = 'canvas' | 'satellite' | 'osm'
export type OverlayName = 'placeNames' | 'relief' | 'heatmap'
export type MapOverlays = Record<OverlayName, boolean>

// Radius en blur van de heatmap in pixels en het gewicht van één brand (0 tot 1) bij een zoomniveau.
export interface HeatmapStop {
  zoom: number
  radius: number
  blur: number
  weight: number
}

export interface LayerOption<T extends string> {
  value: T
  label: string
  hint: string
}

export interface UserPosition {
  longitude: number
  latitude: number
  accuracy: number
}

export type LocationStatus = 'idle' | 'locating' | 'active' | 'error'
