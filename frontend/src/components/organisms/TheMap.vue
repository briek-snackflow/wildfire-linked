<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import 'ol/ol.css'
import OlMap from 'ol/Map'
import View from 'ol/View'
import { Attribution, ScaleLine } from 'ol/control'
import { createEmpty, extend, type Extent } from 'ol/extent'
import { fromLonLat } from 'ol/proj'
import type { FeatureLike } from 'ol/Feature'
import type { Pixel } from 'ol/pixel'
import {
  ANIMATION_DURATION,
  BELGIUM_CENTER,
  CLUSTER_PADDING,
  DEFAULT_ZOOM,
  FIRE_PADDING,
  FIRE_ZOOM,
  LOCATION_ZOOM,
  MAX_ZOOM,
  MIN_ZOOM,
  PAN_STEP,
} from '@/constants/map'
import { createHeatmapLayer } from '@/helpers/map/heatmap'
import { applyLayerVisibility, createMapLayers, layerStack } from '@/helpers/map/layers'
import { createLocationLayer, locationFeatures, positionToCoordinate } from '@/helpers/map/location'
import { animationDuration } from '@/helpers/motion'
import {
  clusterExtent,
  createFireCaseLayers,
  flamePoint,
  singleFireCaseId,
  readFireCaseFeatures,
  type FireCaseCollection,
} from '@/lib/fireCases'
import type { BaseLayerName, MapOverlays, UserPosition } from '@/types/map'

const props = defineProps<{
  baseLayer: BaseLayerName
  overlays: MapOverlays
  position: UserPosition | null
  fireCases?: FireCaseCollection | null
  selected?: number | null
}>()

const emit = defineEmits<{
  select: [id: number]
}>()

const container = useTemplateRef<HTMLDivElement>('container')
const layers = createMapLayers()
const locationLayer = createLocationLayer()
const fireCaseLayers = createFireCaseLayers()
const heatmapLayer = createHeatmapLayer(fireCaseLayers.source)
let map: OlMap | null = null

// Het vlammetje of de cluster onder de muis. Enkel die zijn klikbaar, niet de perimeter.
function clusterAt(pixel: Pixel): FeatureLike | undefined {
  return map?.forEachFeatureAtPixel(pixel, (found) => found, {
    layerFilter: (layer) => layer === fireCaseLayers.flames,
    hitTolerance: 4,
  })
}

// Een klik op een cluster zoomt in tot je de branden apart ziet, een klik op één brand selecteert hem.
function selectAt(pixel: Pixel): void {
  const cluster = clusterAt(pixel)

  if (!cluster) return

  const extent = clusterExtent(cluster)

  if (extent) {
    fitTo(extent, MAX_ZOOM, CLUSTER_PADDING)
    return
  }

  const id = singleFireCaseId(cluster)

  if (id !== undefined) emit('select', id)
}

function showLayers(): void {
  applyLayerVisibility(layers, props.baseLayer, props.overlays)
  heatmapLayer.setVisible(props.overlays.heatmap)
}

function showFireCases(collection: FireCaseCollection | null | undefined): void {
  const source = fireCaseLayers.source

  source?.clear(true)

  if (collection) {
    source?.addFeatures(readFireCaseFeatures(collection))
  }

  markSelected(props.selected)
}

function markSelected(id?: number | null, previous?: number | null): void {
  const source = fireCaseLayers.source

  if (typeof previous === 'number') source?.getFeatureById(previous)?.set('selected', false)
  if (typeof id === 'number') source?.getFeatureById(id)?.set('selected', true)
}

function zoomToFire(id: number): void {
  const feature = fireCaseLayers.source.getFeatureById(id)
  const flame = feature ? flamePoint(feature) : undefined

  if (!map || !feature || !flame) return

  const extent = extend(createEmpty(), flame.getExtent())
  const geometry = feature.getGeometry()

  if (geometry) extend(extent, geometry.getExtent())

  fitTo(extent, FIRE_ZOOM, FIRE_PADDING)
}

function fitTo(extent: Extent, maxZoom: number, padding: number): void {
  map?.getView().fit(extent, {
    padding: Array(4).fill(padding),
    maxZoom,
    duration: animationDuration(ANIMATION_DURATION * 2),
  })
}

function focus(): void {
  container.value?.focus({ preventScroll: true })
}

function goToPosition(position: UserPosition): void {
  const view = map?.getView()

  view?.animate({
    center: positionToCoordinate(position),
    zoom: Math.max(view.getZoom() ?? DEFAULT_ZOOM, LOCATION_ZOOM),
    duration: animationDuration(ANIMATION_DURATION * 2),
  })
}

function showPosition(position: UserPosition | null, previous?: UserPosition | null): void {
  const source = locationLayer.getSource()

  source?.clear(true)

  if (position) {
    source?.addFeatures(locationFeatures(position))
  }

  if (position && !previous) {
    goToPosition(position)
  }
}

function zoom(delta: number): void {
  const view = map?.getView()

  view?.animate({
    zoom: (view.getZoom() ?? DEFAULT_ZOOM) + delta,
    duration: animationDuration(ANIMATION_DURATION),
  })
}

function pan(x: number, y: number): void {
  const view = map?.getView()
  const center = view?.getCenter()
  const resolution = view?.getResolution()

  if (!view || !center || !resolution) return

  view.animate({
    center: [center[0]! + x * PAN_STEP * resolution, center[1]! + y * PAN_STEP * resolution],
    duration: animationDuration(ANIMATION_DURATION),
  })
}

onMounted(() => {
  if (!container.value) return

  showLayers()
  showFireCases(props.fireCases)

  map = new OlMap({
    target: container.value,
    controls: [new ScaleLine(), new Attribution({ collapsible: false })],
    layers: [
      ...layerStack(layers),
      heatmapLayer,
      fireCaseLayers.areas,
      fireCaseLayers.flames,
      locationLayer,
    ],
    view: new View({
      center: fromLonLat(BELGIUM_CENTER),
      zoom: DEFAULT_ZOOM,
      minZoom: MIN_ZOOM,
      maxZoom: MAX_ZOOM,
    }),
  })

  map.on('pointermove', (event) => {
    if (event.dragging || !container.value) return

    container.value.style.cursor = clusterAt(event.pixel) ? 'pointer' : ''
  })

  map.on('singleclick', (event) => selectAt(event.pixel))
})

onBeforeUnmount(() => {
  map?.setTarget(undefined)
  map = null
})

watch(() => [props.baseLayer, props.overlays], showLayers)
watch(() => props.position, showPosition)
watch(() => props.fireCases, showFireCases)
watch(() => props.selected, markSelected)

defineExpose({ zoom, pan, zoomToFire, focus })
</script>

<template>
  <div
    id="map-view"
    ref="container"
    class="map"
    role="application"
    tabindex="0"
    aria-label="Kaart van België. Verschuif met de pijltjestoetsen, zoom met plus en min."
  ></div>
</template>

<style scoped lang="scss">
.map {
  position: absolute;
  inset: 0;
  background-color: $color-surface;

  &:focus-visible {
    outline: none;
    box-shadow: none;

    &::after {
      position: absolute;
      inset: 0;
      z-index: 1;
      border: 0.1875rem solid $color-focus;
      outline: 0.1875rem solid $color-white;
      outline-offset: -0.375rem;
      pointer-events: none;
      content: '';
    }
  }

  :deep(.ol-attribution) {
    right: 0;
    bottom: 0;
    max-width: 100%;
    background-color: $color-white;
    border-radius: $radius-sm 0 0;

    ul {
      text-shadow: none;
    }

    a {
      color: $color-primary-dark;
      text-decoration: underline;
    }
  }

  :deep(.ol-scale-line) {
    right: spacing(3);
    bottom: spacing(8);
    left: auto;
    background-color: $color-white;
  }

  :deep(.ol-scale-line-inner) {
    color: $color-text;
    font-size: 0.75rem;
    border-color: $color-text;
  }
}
</style>
