import Feature, { type FeatureLike } from 'ol/Feature'
import HeatmapLayer from 'ol/layer/Heatmap'
import VectorSource from 'ol/source/Vector'
import type { NumberExpression } from 'ol/style/flat'
import { HEATMAP_GRADIENT, HEATMAP_OPACITY, HEATMAP_ZOOM_STOPS } from '@/constants/map'
import { flamePoint } from '@/lib/fireCases'
import type { HeatmapStop } from '@/types/map'

// Een waarde die vloeiend meegroeit met het zoomniveau, tussen de stappen in HEATMAP_ZOOM_STOPS.
// OpenLayers rekent die expressie zelf uit op de GPU (WebGL), dus niet per brand in JavaScript.
export function zoomExpression(value: (stop: HeatmapStop) => number): NumberExpression {
  return [
    'interpolate',
    ['linear'],
    ['zoom'],
    ...HEATMAP_ZOOM_STOPS.flatMap((stop) => [stop.zoom, value(stop)]),
  ]
}

// Een heatmap rekent met punten. Elke brand telt mee op de plek van zijn vlammetje, net als bij de
// clusters. Voor gasten is dat het midden van de publieke zone, dus nooit de exacte locatie.
function heatPoint(fireCase: FeatureLike): Feature | undefined {
  const point = flamePoint(fireCase)

  return point ? new Feature(point.clone()) : undefined
}

// De heatmap volgt de bron met de branden: komen er branden bij of verdwijnen ze (filters), dan
// past de heatmap zich aan. We houden bij welk punt bij welke brand hoort, zodat we niet bij elke
// brand alle punten opnieuw moeten maken.
function heatmapSource(fireCases: VectorSource): VectorSource {
  const points = new VectorSource()
  const pointOf = new Map<FeatureLike, Feature>()

  const add = (fireCase: FeatureLike) => {
    const point = heatPoint(fireCase)

    if (!point) return

    pointOf.set(fireCase, point)
    points.addFeature(point)
  }

  fireCases.getFeatures().forEach(add)
  fireCases.on('addfeature', (event) => event.feature && add(event.feature))
  fireCases.on('removefeature', (event) => {
    const point = event.feature ? pointOf.get(event.feature) : undefined

    if (!point) return

    pointOf.delete(event.feature!)
    points.removeFeature(point)
  })
  fireCases.on('clear', () => {
    pointOf.clear()
    points.clear(true)
  })

  return points
}

// Branden die dicht bij elkaar liggen tellen op en kleuren rood, een losse brand blijft geel.
// Radius, blur en gewicht per zoomniveau staan in HEATMAP_ZOOM_STOPS.
export function createHeatmapLayer(fireCases: VectorSource): HeatmapLayer {
  return new HeatmapLayer({
    source: heatmapSource(fireCases),
    visible: false,
    opacity: HEATMAP_OPACITY,
    gradient: HEATMAP_GRADIENT,
    radius: zoomExpression((stop) => stop.radius),
    blur: zoomExpression((stop) => stop.blur),
    weight: zoomExpression((stop) => stop.weight),
  })
}
