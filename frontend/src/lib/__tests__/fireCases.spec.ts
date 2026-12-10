import { describe, it, expect, vi, beforeEach } from 'vitest'
import Feature from 'ol/Feature'
import MultiPolygon from 'ol/geom/MultiPolygon'
import Point from 'ol/geom/Point'
import Polygon from 'ol/geom/Polygon'
import { fromLonLat, get as getProjection, toLonLat } from 'ol/proj'
import { containsExtent } from 'ol/extent'
import VectorImageLayer from 'ol/layer/VectorImage'
import Cluster from 'ol/source/Cluster'
import { getDistance } from 'ol/sphere'
import { createXYZ } from 'ol/tilegrid'
import { Circle as CircleStyle, Icon, Style } from 'ol/style'
import { CLUSTER_DISTANCE, CLUSTER_MAX_ZOOM } from '@/constants/map'
import {
  AREA_IMAGE_RATIO,
  clusterExtent,
  clusterPoint,
  createFireCaseLayers,
  fetchFireCases,
  fireAreaStyle,
  fireClusterStyle,
  fireFlameStyle,
  fireMarkerStyle,
  flamePoint,
  formatDate,
  PUBLIC_AREA_MIN_PIXELS,
  publicAreaFits,
  readFireCaseFeatures,
  singleFireCaseId,
} from '../fireCases'
import { FLAME_ANCHOR, FLAME_ANCHOR_CENTER, FLAME_COLORS } from '@/helpers/map/flame'

const collection = {
  type: 'FeatureCollection' as const,
  features: [
    {
      type: 'Feature',
      id: 1,
      geometry: {
        type: 'MultiPolygon',
        coordinates: [
          [
            [
              [5.3, 51.1],
              [5.31, 51.1],
              [5.31, 51.11],
              [5.3, 51.1],
            ],
          ],
        ],
      },
      properties: { case_code: 'BE260001', has_perimeter: true },
    },
    {
      type: 'Feature',
      id: 2,
      geometry: { type: 'Point', coordinates: [4.35, 50.85] },
      properties: { case_code: 'BE260002', has_perimeter: false },
    },
  ],
}

describe('fireCases', () => {
  beforeEach(() => {
    localStorage.clear()
  })

  it('fetches the fire cases from the backend', async () => {
    const fetchMock = vi.fn<typeof fetch>().mockResolvedValue({
      ok: true,
      status: 200,
      json: () => Promise.resolve(collection),
    } as Response)
    vi.stubGlobal('fetch', fetchMock)

    const result = await fetchFireCases()

    expect(fetchMock.mock.calls[0]?.[0]).toBe('/api/v1/fire-cases/geojson')
    expect(result.features).toHaveLength(2)
  })

  it('throws when the backend refuses, so the map can show an error', async () => {
    vi.stubGlobal(
      'fetch',
      vi.fn<typeof fetch>().mockResolvedValue({ ok: false, status: 401 } as Response),
    )

    await expect(fetchFireCases()).rejects.toThrow('De branden konden niet geladen worden.')
  })

  it('puts every fire case on the map in the projection of OpenLayers', () => {
    const features = createFireCaseLayers(collection).areas.getSource()?.getFeatures() ?? []

    expect(features).toHaveLength(2)

    const point = features.find((feature) => feature.get('case_code') === 'BE260002')
    const geometry = point?.getGeometry()
    expect(geometry).toBeInstanceOf(Point)

    const coordinates = (geometry as Point).getCoordinates()
    const expected = fromLonLat([4.35, 50.85])

    expect(coordinates[0]).toBeCloseTo(expected[0] ?? 0)
    expect(coordinates[1]).toBeCloseTo(expected[1] ?? 0)
  })

  it('starts with empty layers when there are no fire cases yet', () => {
    const { source, areas, flames } = createFireCaseLayers()

    expect(source.getFeatures()).toHaveLength(0)
    expect(areas.getSource()).toBe(source)
    expect(flames.getSource()?.getSource()).toBe(source)
  })

  it('reads the fire cases as features for an existing layer', () => {
    expect(readFireCaseFeatures(collection)).toHaveLength(2)
  })

  it('draws a perimeter as an area and a fire without perimeter only as a flame', () => {
    const point = new Feature(new Point([0, 0]))

    expect(fireAreaStyle(point)).toBeUndefined()
    expect(fireFlameStyle(point).getImage()).toBeInstanceOf(Icon)
    expect(flamePoint(point)?.getCoordinates()).toEqual([0, 0])
  })

  it('puts the flame of a perimeter inside the perimeter', () => {
    const area = new Feature(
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
    const point = fireFlameStyle(area).getGeometryFunction()(area)

    expect(fireAreaStyle(area)?.getFill()).not.toBeNull()
    expect(point).toBeInstanceOf(Point)
    expect(area.getGeometry()?.intersectsCoordinate((point as Point).getCoordinates())).toBe(true)
  })

  it('puts the flame on the ignition point when it is known', () => {
    const [withPerimeter, withPoint] = readFireCaseFeatures({
      type: 'FeatureCollection',
      features: collection.features.map((feature) => ({
        ...feature,
        properties: {
          ...feature.properties,
          ignition_point: { type: 'Point', coordinates: [4.36, 50.86] },
        },
      })),
    })
    const ignition = fromLonLat([4.36, 50.86])

    for (const feature of [withPerimeter!, withPoint!]) {
      const point = fireFlameStyle(feature).getGeometryFunction()(feature) as Point

      expect(point.getCoordinates()[0]).toBeCloseTo(ignition[0]!, 3)
      expect(point.getCoordinates()[1]).toBeCloseTo(ignition[1]!, 3)
    }
  })

  it('keeps the flame on the fire when there is no ignition point', () => {
    const [, withPoint] = readFireCaseFeatures({
      type: 'FeatureCollection',
      features: collection.features.map((feature) => ({
        ...feature,
        properties: { ...feature.properties, ignition_point: null },
      })),
    })
    const point = flamePoint(withPoint!)!

    expect(point.getCoordinates()[0]).toBeCloseTo(fromLonLat([4.35, 50.85])[0]!, 3)
  })

  it('colours the flame after the status of the fire', () => {
    const flameOf = (status: string) => {
      const image = fireFlameStyle(new Feature({ geometry: new Point([0, 0]), status })).getImage()

      return image instanceof Icon ? decodeURIComponent(image.getSrc() ?? '') : ''
    }

    expect(flameOf('found')).toContain(FLAME_COLORS.found.fill)
    expect(flameOf('registered')).toContain(FLAME_COLORS.registered.fill)
    expect(flameOf('complete')).toContain(FLAME_COLORS.complete.fill)
    expect(flameOf('onbekend')).toBe(flameOf('registered'))
  })

  it('draws a circle around the selected flame and keeps the flame the same size', () => {
    const flame = new Feature({ geometry: new Point([0, 0]), status: 'found' })

    expect(fireMarkerStyle(flame)).toBe(fireFlameStyle(flame))

    flame.set('selected', true)
    const [ring, selected] = fireMarkerStyle(flame) as Style[]

    expect(ring!.getImage()).toBeInstanceOf(CircleStyle)
    expect(ring!.getGeometryFunction()(flame)).toBeInstanceOf(Point)
    expect(selected!.getImage()!.getScale()).toBe(1)
    expect(selected!.getZIndex()).toBeGreaterThan(0)
  })

  it('draws the public zone of a guest as a circle with the radius in meters', () => {
    const [zone] = readFireCaseFeatures({
      type: 'FeatureCollection',
      features: [
        {
          type: 'Feature',
          id: 3,
          geometry: { type: 'Point', coordinates: [5.3, 51.1] },
          properties: {
            case_code: 'BE260003',
            detected_at: '2026-08-19T13:45:00+00:00',
            status: 'found',
            municipality: 'Mol',
            area_ha: null,
            has_perimeter: false,
            radius_m: 3000,
          },
        },
      ],
    })

    const circle = zone?.getGeometry()
    expect(circle).toBeInstanceOf(Polygon)

    // Elk punt van de rand ligt 3000 m van het middelpunt, gemeten op de bol (niet op de kaart).
    const center = [5.3, 51.1]
    const ring = (circle as Polygon).getCoordinates()[0] ?? []
    for (const coordinate of ring) {
      expect(getDistance(center, toLonLat(coordinate))).toBeCloseTo(3000, -1)
    }

    const point = flamePoint(zone!)!

    expect(fireAreaStyle(zone!)?.getStroke()?.getLineDash()).toEqual([6, 6])
    expect(fireFlameStyle(zone!).getImage()).toBeInstanceOf(Icon)
    expect(point.getCoordinates()[0]).toBeCloseTo(fromLonLat(center)[0]!, 3)
    expect(point.getCoordinates()[1]).toBeCloseTo(fromLonLat(center)[1]!, 3)
  })

  describe('public zone and flame (#168)', () => {
    function zoneOf(radius: number): Feature {
      const [zone] = readFireCaseFeatures({
        type: 'FeatureCollection',
        features: [
          {
            type: 'Feature',
            id: 4,
            geometry: { type: 'Point', coordinates: [5.3, 51.1] },
            properties: {
              case_code: 'BE260004',
              detected_at: '2026-08-19T13:45:00+00:00',
              status: 'found',
              municipality: 'Mol',
              area_ha: null,
              has_perimeter: false,
              radius_m: radius,
            },
          },
        ],
      })

      return zone!
    }

    // Straal van de cirkel in EPSG:3857 (groter dan in meter, want de kaart rekt uit in België).
    function mapRadius(zone: Feature): number {
      const extent = zone.getGeometry()!.getExtent()

      return (extent[2]! - extent[0]!) / 2
    }

    it('hides a zone that is too small for the flame and shows it when you zoom in', () => {
      const zone = zoneOf(500)
      const fitsExactly = mapRadius(zone) / PUBLIC_AREA_MIN_PIXELS

      // Uitgezoomd (veel meter per pixel): de zone is maar een paar pixels, dus enkel het vlammetje.
      expect(publicAreaFits(zone, fitsExactly * 2)).toBe(false)
      expect(fireAreaStyle(zone, fitsExactly * 2)).toBeUndefined()

      // Ingezoomd: de zone is groot genoeg en verschijnt.
      expect(publicAreaFits(zone, fitsExactly)).toBe(true)
      expect(
        fireAreaStyle(zone, fitsExactly / 2)
          ?.getStroke()
          ?.getLineDash(),
      ).toEqual([6, 6])
    })

    it('shows a large zone sooner than a small one', () => {
      // Hier is een zone van 500 m maar half zo groot als nodig, een zone van 3000 m wel groot genoeg.
      const resolution = (mapRadius(zoneOf(500)) / PUBLIC_AREA_MIN_PIXELS) * 2

      expect(fireAreaStyle(zoneOf(500), resolution)).toBeUndefined()
      expect(fireAreaStyle(zoneOf(3000), resolution)).toBeDefined()
    })

    it('puts the flame in the middle of a public zone and keeps the pin for an exact location', () => {
      const exact = new Feature({ geometry: new Point([0, 0]), status: 'found' })

      // Elke zone gebruikt hetzelfde gecentreerde vlammetje, een exacte locatie de speld.
      expect(fireFlameStyle(zoneOf(500))).toBe(fireFlameStyle(zoneOf(3000)))
      expect(fireFlameStyle(zoneOf(500))).not.toBe(fireFlameStyle(exact))
      expect(FLAME_ANCHOR_CENTER).toEqual([0.5, 0.5])
      expect(FLAME_ANCHOR[1]).toBeGreaterThan(0.9)
    })

    it('puts the selection ring around the centered flame', () => {
      const zone = zoneOf(500)
      const exact = new Feature({ geometry: new Point([0, 0]), status: 'found' })
      zone.set('selected', true)
      exact.set('selected', true)

      const [zoneRing] = fireMarkerStyle(zone) as Style[]
      const [pinRing] = fireMarkerStyle(exact) as Style[]

      expect(zoneRing!.getImage()!.getDisplacement()).toEqual([0, 0])
      expect(pinRing!.getImage()!.getDisplacement()).toEqual([0, 10])
    })
  })

  describe('clusters', () => {
    const perimeter = () =>
      new Feature({
        geometry: new MultiPolygon([
          [
            [
              [0, 0],
              [100, 0],
              [100, 100],
              [0, 0],
            ],
          ],
        ]),
        status: 'found',
      })
    const flame = (id: number, coordinates = [0, 0]) => {
      const feature = new Feature({ geometry: new Point(coordinates), status: 'found' })
      feature.setId(id)

      return feature
    }
    const clusterOf = (...features: Feature[]) =>
      new Feature({ geometry: new Point([50, 50]), features })

    it('groups the flames in a cluster, the perimeters stay apart', () => {
      const { areas, flames } = createFireCaseLayers(collection)

      expect(flames.getSource()).toBeInstanceOf(Cluster)
      expect(flames.getSource()?.getDistance()).toBe(CLUSTER_DISTANCE)
      expect(areas.getSource()).not.toBeInstanceOf(Cluster)
    })

    // Laat de Cluster-bron rekenen zoals bij een render, op een resolutie in meter per pixel.
    const clusterAt = (layers: ReturnType<typeof createFireCaseLayers>, resolution: number) => {
      layers.flames
        .getSource()!
        .loadFeatures([-1e8, -1e8, 1e8, 1e8], resolution, getProjection('EPSG:3857')!)
    }
    const areaStyleOf = (layers: ReturnType<typeof createFireCaseLayers>, caseCode: string) => {
      const fireCase = layers.source
        .getFeatures()
        .find((feature) => feature.get('case_code') === caseCode)!

      return layers.areas.getStyleFunction()!(fireCase, 1) as Style | undefined
    }

    it('hides the perimeter of a fire case that is in a cluster with other fire cases', () => {
      const layers = createFireCaseLayers(collection)

      // Uitgezoomd: de twee branden liggen minder dan CLUSTER_DISTANCE pixels uit elkaar.
      clusterAt(layers, 100_000)

      expect(layers.flames.getSource()?.getFeatures()).toHaveLength(1)
      expect(areaStyleOf(layers, 'BE260001')).toBeUndefined()
    })

    it('draws the perimeters as one image larger than the view, so dragging shows them whole (#169)', () => {
      const { areas } = createFireCaseLayers(collection)

      expect(areas).toBeInstanceOf(VectorImageLayer)
      expect(AREA_IMAGE_RATIO).toBeGreaterThan(1)
    })

    it('only redraws the perimeters when the clusters really change (#169)', async () => {
      const layers = createFireCaseLayers(collection)
      const redraw = vi.spyOn(layers.areas, 'changed')
      const settled = () => new Promise<void>((resolve) => queueMicrotask(resolve))

      clusterAt(layers, 100_000)
      await settled()
      expect(redraw).toHaveBeenCalledTimes(1)

      // Zelfde clusters op een iets andere zoom: niets opnieuw tekenen.
      clusterAt(layers, 90_000)
      await settled()
      expect(redraw).toHaveBeenCalledTimes(1)

      // Nu liggen de branden apart: wel opnieuw tekenen.
      clusterAt(layers, 1)
      await settled()
      expect(redraw).toHaveBeenCalledTimes(2)
    })

    it('shows the perimeter again when the fire cases are apart', () => {
      const layers = createFireCaseLayers(collection)

      clusterAt(layers, 100_000)
      clusterAt(layers, 1)

      expect(layers.flames.getSource()?.getFeatures()).toHaveLength(2)
      expect(areaStyleOf(layers, 'BE260001')?.getFill()).not.toBeNull()
    })

    it('gets every fire case out of its cluster when you zoom in far enough', () => {
      // Twee branden op exact hetzelfde punt: die liggen op geen enkel zoomniveau uit elkaar.
      const layers = createFireCaseLayers({
        type: 'FeatureCollection',
        features: [1, 2].map((id) => ({
          type: 'Feature',
          id,
          geometry: { type: 'Point', coordinates: [4.35, 50.85] },
          properties: { case_code: `BE26000${id}`, has_perimeter: false },
        })),
      })
      const resolutionAt = (zoom: number) => createXYZ().getResolution(zoom)

      clusterAt(layers, resolutionAt(CLUSTER_MAX_ZOOM))
      expect(layers.flames.getSource()?.getFeatures()).toHaveLength(1)

      clusterAt(layers, resolutionAt(CLUSTER_MAX_ZOOM + 1))
      const clusters = layers.flames.getSource()?.getFeatures() ?? []

      expect(clusters).toHaveLength(2)
      expect(clusters.map(singleFireCaseId).sort()).toEqual([1, 2])
    })

    it('counts a fire case in a cluster on its flame', () => {
      const area = perimeter()
      const point = clusterPoint(area)

      expect(point?.getCoordinates()).toEqual(flamePoint(area)?.getCoordinates())
      expect(area.getGeometry()?.intersectsCoordinate(point!.getCoordinates())).toBe(true)
    })

    it('shows the number of fire cases on a cluster', () => {
      const style = fireClusterStyle(clusterOf(flame(1), flame(2), perimeter())) as Style

      expect(style.getImage()).toBeInstanceOf(CircleStyle)
      expect(style.getText()?.getText()).toBe('3')
    })

    it('draws a cluster of one fire case as its flame', () => {
      const fireCase = flame(1)

      expect(fireClusterStyle(clusterOf(fireCase))).toBe(fireMarkerStyle(fireCase))
    })

    it('keeps the circle around a selected fire case in a cluster of one', () => {
      const fireCase = flame(1)
      fireCase.set('selected', true)

      const [ring] = fireClusterStyle(clusterOf(fireCase)) as Style[]

      expect(ring?.getImage()).toBeInstanceOf(CircleStyle)
    })

    it('draws nothing for an empty cluster', () => {
      expect(fireClusterStyle(clusterOf())).toEqual([])
    })

    it('selects only a cluster of one fire case', () => {
      expect(singleFireCaseId(clusterOf(flame(7)))).toBe(7)
      expect(singleFireCaseId(clusterOf(flame(7), flame(8)))).toBeUndefined()
    })

    it('zooms to all fire cases of a cluster', () => {
      const area = perimeter()
      const dot = flame(2, [500, 500])
      const extent = clusterExtent(clusterOf(area, dot))

      expect(extent).not.toBeNull()
      expect(containsExtent(extent!, area.getGeometry()!.getExtent())).toBe(true)
      expect(containsExtent(extent!, dot.getGeometry()!.getExtent())).toBe(true)
    })

    it('does not zoom on a cluster of one fire case', () => {
      expect(clusterExtent(clusterOf(perimeter()))).toBeNull()
    })
  })

  it('shows the date in Dutch', () => {
    expect(formatDate('2026-11-01T10:00:00+00:00')).toBe('1 november 2026')
  })
})
