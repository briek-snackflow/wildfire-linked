import TileLayer from 'ol/layer/Tile'
import OSM from 'ol/source/OSM'
import XYZ from 'ol/source/XYZ'
import type { BaseLayerName, MapOverlays } from '@/types/map'

const ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services'
const ESRI_ATTRIBUTION = '© <a href="https://www.esri.com">Esri</a>'

export interface MapLayers {
  base: Record<BaseLayerName, TileLayer>
  canvasLabels: TileLayer
  placeNames: TileLayer
  relief: TileLayer
}

function esriLayer(path: string, maxZoom: number, attributions?: string, opacity = 1): TileLayer {
  return new TileLayer({
    opacity,
    visible: false,
    source: new XYZ({
      url: `${ESRI}/${path}/MapServer/tile/{z}/{y}/{x}`,
      crossOrigin: 'anonymous',
      attributions,
      maxZoom,
    }),
  })
}

export function createMapLayers(): MapLayers {
  return {
    base: {
      canvas: esriLayer('Canvas/World_Light_Gray_Base', 16, ESRI_ATTRIBUTION),
      satellite: esriLayer('World_Imagery', 19, ESRI_ATTRIBUTION),
      osm: new TileLayer({ visible: false, source: new OSM() }),
    },
    canvasLabels: esriLayer('Canvas/World_Light_Gray_Reference', 16),
    placeNames: esriLayer('Reference/World_Boundaries_and_Places', 19),
    relief: esriLayer('Elevation/World_Hillshade', 16, ESRI_ATTRIBUTION, 0.45),
  }
}

export function layerStack(layers: MapLayers): TileLayer[] {
  return [...Object.values(layers.base), layers.relief, layers.canvasLabels, layers.placeNames]
}

export function applyLayerVisibility(
  layers: MapLayers,
  baseLayer: BaseLayerName,
  overlays: MapOverlays,
): void {
  for (const [name, layer] of Object.entries(layers.base)) {
    layer.setVisible(name === baseLayer)
  }

  layers.canvasLabels.setVisible(baseLayer === 'canvas')
  layers.placeNames.setVisible(overlays.placeNames && baseLayer === 'satellite')
  layers.relief.setVisible(overlays.relief)
}
