<script setup lang="ts">
import { Minus, Plus } from '@lucide/vue'
import { AspectRatio } from 'reka-ui'
import { onBeforeUnmount, onMounted, useTemplateRef, watch } from 'vue'
import 'ol/ol.css'
import Feature from 'ol/Feature'
import OlMap from 'ol/Map'
import View from 'ol/View'
import { Attribution, ScaleLine } from 'ol/control'
import LineString from 'ol/geom/LineString'
import Point from 'ol/geom/Point'
import { defaults as defaultInteractions } from 'ol/interaction/defaults'
import VectorLayer from 'ol/layer/Vector'
import { fromLonLat } from 'ol/proj'
import VectorSource from 'ol/source/Vector'
import { Circle, Fill, Stroke, Style } from 'ol/style'
import { createEmpty, extend } from 'ol/extent'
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
import { fireFlameStyle } from '@/lib/fireCases'
import type { FireRoute } from '@/lib/route'
import type { FireDetail } from '@/types/fireDetail'

const props = defineProps<{
  fire: FireDetail
  // De route van de snelste brandweerpost (OSRM). Zolang ze er niet is, toont de kaart enkel de brand.
  route?: FireRoute | null
}>()

// De route als donkere lijn met een witte rand, zodat ze op elke achtergrond leesbaar is.
// Dezelfde kleur als $color-route in styles/config/_colors.scss.
const ROUTE_STYLE = [
  new Style({ stroke: new Stroke({ color: '#ffffff', width: 7 }) }),
  new Style({ stroke: new Stroke({ color: '#1d6fa5', width: 4 }) }),
]

const STATION_STYLE = new Style({
  image: new Circle({
    radius: 8,
    fill: new Fill({ color: '#1d6fa5' }),
    stroke: new Stroke({ color: '#ffffff', width: 3 }),
  }),
})

const container = useTemplateRef<HTMLDivElement>('container')
const layers = createMapLayers()
const flames = new VectorSource()
const routes = new VectorSource()
let map: OlMap | null = null

// Zet het vlammetje op de plaats van de brand en zoom ernaartoe.
function showFire(fire: FireDetail): void {
  flames.clear(true)
  flames.addFeature(
    new Feature({
      geometry: new Point(fromLonLat(fire.location.coordinates)),
      status: fire.status,
    }),
  )

  fit(false)
}

// Tekent de route en de post. De kaart zoomt dan uit tot ze de brand en de post samen toont.
function showRoute(route: FireRoute | null | undefined): void {
  routes.clear(true)

  if (route) {
    const line = new Feature({
      geometry: new LineString(route.route.geometry.coordinates.map((point) => fromLonLat(point))),
    })
    line.setStyle(ROUTE_STYLE)

    const station = new Feature({ geometry: new Point(fromLonLat(route.station.coordinates)) })
    station.setStyle(STATION_STYLE)

    routes.addFeatures([line, station])
  }

  fit(Boolean(route))
}

function fit(animate = true): void {
  const view = map?.getView()
  const extent = createEmpty()

  // Het vak rond de brand, en rond de route als die er is.
  for (const source of [flames, routes]) {
    const part = source.getExtent()

    if (part && !source.isEmpty()) extend(extent, part)
  }

  if (!view || flames.isEmpty()) return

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
      new VectorLayer({ source: routes }),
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
  showRoute(props.route)
})

onBeforeUnmount(() => {
  map?.setTarget(undefined)
  map = null
})

watch(() => props.fire, showFire)
watch(() => props.route, showRoute)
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
