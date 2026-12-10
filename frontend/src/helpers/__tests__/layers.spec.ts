import { describe, it, expect } from 'vitest'
import { applyLayerVisibility, createMapLayers, layerStack } from '../map/layers'

describe('applyLayerVisibility', () => {
  it('shows exactly one base layer', () => {
    const layers = createMapLayers()

    applyLayerVisibility(layers, 'osm', { placeNames: false, relief: false, heatmap: false })

    expect(layers.base.osm.getVisible()).toBe(true)
    expect(layers.base.canvas.getVisible()).toBe(false)
    expect(layers.base.satellite.getVisible()).toBe(false)
  })

  it('stacks the relief on top of the base layer', () => {
    const layers = createMapLayers()

    applyLayerVisibility(layers, 'canvas', { placeNames: false, relief: true, heatmap: false })

    expect(layers.relief.getVisible()).toBe(true)
    expect(layerStack(layers).indexOf(layers.relief)).toBeGreaterThan(
      layerStack(layers).indexOf(layers.base.canvas),
    )
  })

  it('shows the place names only on the satellite images', () => {
    const layers = createMapLayers()

    applyLayerVisibility(layers, 'osm', { placeNames: true, relief: false, heatmap: false })
    expect(layers.placeNames.getVisible()).toBe(false)

    applyLayerVisibility(layers, 'satellite', { placeNames: true, relief: false, heatmap: false })
    expect(layers.placeNames.getVisible()).toBe(true)
  })
})
