import { describe, it, expect } from 'vitest'
import { FLAME_COLORS, FLAME_STATUSES, flameDataUri, flameSvg } from '@/helpers/map/flame'

describe('flame', () => {
  it('has a colour for every status', () => {
    expect(FLAME_STATUSES).toEqual(['found', 'registered', 'complete'])
  })

  it('draws the flame in the colour of the status', () => {
    const svg = new DOMParser().parseFromString(flameSvg('found'), 'image/svg+xml')
    const [flame, core] = [...svg.querySelectorAll('path')]

    expect(svg.querySelectorAll('path')).toHaveLength(2)
    expect(flame?.getAttribute('fill')).toBe(FLAME_COLORS.found.fill)
    expect(flame?.getAttribute('stroke')).toBe(FLAME_COLORS.found.stroke)
    expect(core?.getAttribute('fill')).toBe(FLAME_COLORS.found.core)
  })

  it('can be used as the source of an image', () => {
    const uri = flameDataUri('complete')

    expect(uri.startsWith('data:image/svg+xml')).toBe(true)
    expect(decodeURIComponent(uri)).toContain(FLAME_COLORS.complete.fill)
  })
})
