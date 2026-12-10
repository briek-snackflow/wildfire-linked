<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue'
import { AspectRatio } from 'reka-ui'
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import 'ol/ol.css'
import Feature from 'ol/Feature'
import OlMap from 'ol/Map'
import View from 'ol/View'
import { Attribution, ScaleLine } from 'ol/control'
import { createEmpty, extend, isEmpty } from 'ol/extent'
import GeoJSON from 'ol/format/GeoJSON'
import Point from 'ol/geom/Point'
import { circular } from 'ol/geom/Polygon'
import { defaults as defaultInteractions } from 'ol/interaction/defaults'
import VectorLayer from 'ol/layer/Vector'
import VectorImageLayer from 'ol/layer/VectorImage'
import { fromLonLat } from 'ol/proj'
import VectorSource from 'ol/source/Vector'
import { Stroke, Style } from 'ol/style'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import {
  ANIMATION_DURATION,
  BELGIUM_CENTER,
  DEFAULT_OVERLAYS,
  DEFAULT_ZOOM,
  FIRE_PADDING,
  FIRE_ZOOM,
  MAX_ZOOM,
  MIN_ZOOM,
} from '@/constants/map'
import { applyLayerVisibility, createMapLayers, layerStack } from '@/helpers/map/layers'
import { animationDuration } from '@/helpers/motion'
import { AREA_IMAGE_RATIO, fireAreaStyle, fireFlameStyle } from '@/lib/fireCases'
import type { FireDetail } from '@/types/fireDetail'

const CIRCLE_POINTS = 64

const props = defineProps<{
  fire: FireDetail
}>()

const container = useTemplateRef<HTMLDivElement>('container')
const layers = createMapLayers()
const areas = new VectorSource()
const history = new VectorSource()
const flames = new VectorSource()
let map: OlMap | null = null

const historyStyle = new Style({
  stroke: new Stroke({ color: '#5f574f', width: 1.5, lineDash: [4, 4] }),
})

function readGeometry(geometry: object) {
  return new GeoJSON().readGeometry(geometry, {
    dataProjection: 'EPSG:4326',
    featureProjection: 'EPSG:3857',
  })
}

function flamePosition(fire: FireDetail): [number, number] | undefined {
  return (
    fire.location?.ignition_point?.coordinates ??
    fire.location?.exact_location.coordinates ??
    fire.public_area?.center.coordinates
  )
}

function showFire(fire: FireDetail): void {
  areas.clear(true)
  history.clear(true)
  flames.clear(true)

  if (fire.public_area) {
    const zone = circular(
      fire.public_area.center.coordinates,
      fire.public_area.radius_m,
      CIRCLE_POINTS,
    )

    areas.addFeature(
      new Feature({
        geometry: zone.transform('EPSG:4326', 'EPSG:3857'),
        radius_m: fire.public_area.radius_m,
      }),
    )
  }

  for (const perimeter of fire.perimeters ?? []) {
    if (!perimeter.perimeter) continue

    const geometry = readGeometry(perimeter.perimeter)

    if (!geometry) continue

    const feature = new Feature({ geometry })

    if (perimeter.is_current) {
      areas.addFeature(feature)
    } else {
      history.addFeature(feature)
    }
  }

  const position = flamePosition(fire)

  if (position) {
    // Zonder exacte locatie staat het vlammetje in het midden van de publieke zone (radius_m).
    const zone = fire.location ? undefined : fire.public_area?.radius_m

    flames.addFeature(
      new Feature({
        geometry: new Point(fromLonLat(position)),
        status: fire.status,
        radius_m: zone,
      }),
    )
  }

  fit(false)
}

function fit(animate = true): void {
  const view = map?.getView()
  const extent = createEmpty()

  for (const source of [areas, flames]) {
    const sourceExtent = source.getExtent()

    if (sourceExtent && !source.isEmpty()) extend(extent, sourceExtent)
  }

  if (!view || isEmpty(extent)) return

  view.fit(extent, {
    padding: Array(4).fill(FIRE_PADDING),
    maxZoom: FIRE_ZOOM,
    duration: animate ? animationDuration(ANIMATION_DURATION * 2) : 0,
  })
}

function zoom(delta: number): void {
  const view = map?.getView()

  view?.animate({
    zoom: (view.getZoom() ?? DEFAULT_ZOOM) + delta,
    duration: animationDuration(ANIMATION_DURATION),
  })
}

onMounted(() => {
  if (!container.value) return

  applyLayerVisibility(layers, 'canvas', DEFAULT_OVERLAYS)

  map = new OlMap({
    target: container.value,
    controls: [new ScaleLine(), new Attribution({ collapsible: false })],
    interactions: defaultInteractions({ mouseWheelZoom: false }),
    layers: [
      ...layerStack(layers),
      new VectorLayer({ source: history, style: historyStyle }),
      new VectorImageLayer({ source: areas, style: fireAreaStyle, imageRatio: AREA_IMAGE_RATIO }),
      new VectorLayer({ source: flames, style: fireFlameStyle }),
    ],
    view: new View({
      center: fromLonLat(BELGIUM_CENTER),
      zoom: DEFAULT_ZOOM,
      minZoom: MIN_ZOOM,
      maxZoom: MAX_ZOOM,
    }),
  })

  showFire(props.fire)
})

onBeforeUnmount(() => {
  map?.setTarget(undefined)
  map = null
})

watch(() => props.fire, showFire)
</script>

<template>
  <AspectRatio :ratio="4 / 3" class="fire-map">
    <div
      ref="container"
      class="fire-map_view"
      role="application"
      tabindex="0"
      :aria-label="`Kaart van brand ${fire.case_code}. Verschuif met de pijltjestoetsen, zoom met plus en min.`"
    ></div>
    <div class="fire-map_zoom" role="group" aria-label="Zoomen">
      <BaseIconButton label="Inzoomen" tooltip-side="right" @click="zoom(1)">
        <Plus aria-hidden="true" />
      </BaseIconButton>
      <BaseIconButton label="Uitzoomen" tooltip-side="right" @click="zoom(-1)">
        <Minus aria-hidden="true" />
      </BaseIconButton>
    </div>
  </AspectRatio>
</template>

<style scoped lang="scss">
.fire-map {
  overflow: hidden;
  background-color: $color-surface;
  border: 0.0625rem solid $color-border;
  border-radius: $radius-md;

  &_view {
    position: absolute;
    inset: 0;

    &:focus-visible {
      outline: 0.1875rem solid $color-focus;
      outline-offset: -0.1875rem;
    }
  }

  &_zoom {
    position: absolute;
    top: spacing(2);
    left: spacing(2);
    display: flex;
    flex-direction: column;
    gap: spacing(1);

    :deep(button) {
      width: 2.25rem;
      height: 2.25rem;
      box-shadow: $shadow-sm;
    }

    svg {
      width: 1.125rem;
      height: 1.125rem;
    }
  }

  :deep(.ol-attribution) {
    right: 0;
    bottom: 0;
    max-width: 100%;
    background-color: $color-white;
    border-radius: $radius-sm 0 0;

    ul {
      font-size: 0.6875rem;
      text-shadow: none;
    }

    a {
      color: $color-primary-dark;
      text-decoration: underline;
    }
  }

  :deep(.ol-scale-line) {
    bottom: spacing(2);
    left: spacing(2);
    background-color: $color-white;
  }

  :deep(.ol-scale-line-inner) {
    color: $color-text;
    font-size: 0.6875rem;
    border-color: $color-text;
  }
}
</style>
