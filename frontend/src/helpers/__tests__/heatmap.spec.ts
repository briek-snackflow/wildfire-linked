import { describe, it, expect } from 'vitest'
import Feature from 'ol/Feature'
import MultiPolygon from 'ol/geom/MultiPolygon'
import Point from 'ol/geom/Point'
import HeatmapLayer from 'ol/layer/Heatmap'
import VectorSource from 'ol/source/Vector'
import { HEATMAP_GRADIENT, HEATMAP_ZOOM_STOPS, MAX_ZOOM, MIN_ZOOM } from '@/constants/map'
import { createHeatmapLayer, zoomExpression } from '../map/heatmap'

const dot = (x: number, y: number) => new Feature(new Point([x, y]))
const perimeter = () =>
  new Feature(
    new MultiPolygon([
      [
        [
          [0, 0],
          [100, 0],
          [100, 100],
          [0, 0],
        ],
      ],
    ]),
  )
const pointsOf = (layer: HeatmapLayer) => layer.getSource()?.getFeatures() ?? []

describe('heatmap', () => {
  it('is a heatmap layer that starts hidden', () => {
    const layer = createHeatmapLayer(new VectorSource())

    expect(layer).toBeInstanceOf(HeatmapLayer)
    expect(layer.getVisible()).toBe(false)
  })

  it('turns every fire case into one point, also a perimeter', () => {
    const area = perimeter()
    const layer = createHeatmapLayer(new VectorSource({ features: [dot(10, 20), area] }))
    const points = pointsOf(layer).map((point) => point.getGeometry())

    expect(points).toHaveLength(2)
    expect(points.every((point) => point instanceof Point)).toBe(true)
    expect(area.getGeometry()?.intersectsCoordinate((points[1] as Point).getCoordinates())).toBe(
      true,
    )
  })

  it('follows the fire cases when the filters change', () => {
    const fireCases = new VectorSource()
    const layer = createHeatmapLayer(fireCases)
    const first = dot(0, 0)

    fireCases.addFeatures([first, dot(5, 5), dot(9, 9)])
    expect(pointsOf(layer)).toHaveLength(3)

    fireCases.removeFeature(first)
    expect(pointsOf(layer)).toHaveLength(2)

    fireCases.clear(true)
    expect(pointsOf(layer)).toHaveLength(0)
  })

  it('does not move the point when the original fire case is changed', () => {
    const fireCase = dot(0, 0)
    const layer = createHeatmapLayer(new VectorSource({ features: [fireCase] }))

    ;(fireCase.getGeometry() as Point).setCoordinates([50, 50])

    const [point] = pointsOf(layer)

    expect((point!.getGeometry() as Point).getCoordinates()).toEqual([0, 0])
  })

  it('grows the radius and the blur and lowers the weight when you zoom in', () => {
    const layer = createHeatmapLayer(new VectorSource())

    expect(layer.getRadius()).toEqual(zoomExpression((stop) => stop.radius))
    expect(layer.getBlur()).toEqual(zoomExpression((stop) => stop.blur))
    expect(zoomExpression((stop) => stop.weight)).toEqual([
      'interpolate',
      ['linear'],
      ['zoom'],
      ...HEATMAP_ZOOM_STOPS.flatMap((stop) => [stop.zoom, stop.weight]),
    ])

    HEATMAP_ZOOM_STOPS.slice(1).forEach((next, index) => {
      const previous = HEATMAP_ZOOM_STOPS[index]!

      expect(next.zoom).toBeGreaterThan(previous.zoom)
      expect(next.radius).toBeGreaterThan(previous.radius)
      expect(next.weight).toBeLessThan(previous.weight)
    })
  })

  it('covers every zoom level of the map', () => {
    expect(HEATMAP_ZOOM_STOPS[0]?.zoom).toBe(MIN_ZOOM)
    expect(HEATMAP_ZOOM_STOPS[HEATMAP_ZOOM_STOPS.length - 1]?.zoom).toBe(MAX_ZOOM)
  })

  // De kleur hangt af van de som van de gewichten (HEATMAP_GRADIENT): 0,2 is geel, 0,6 rood en vanaf 1
  // de donkerste kleur.
  it('turns fires together dark red zoomed out and a single fire yellow zoomed in', () => {
    const zoomedOut = HEATMAP_ZOOM_STOPS[0]!
    const zoomedIn = HEATMAP_ZOOM_STOPS[HEATMAP_ZOOM_STOPS.length - 1]!

    expect(zoomedOut.weight * 2).toBeGreaterThanOrEqual(1)
    expect(zoomedIn.weight).toBeLessThanOrEqual(0.2)
    expect(HEATMAP_GRADIENT).toHaveLength(6)
  })
})
