import { describe, expect, it } from 'vitest'
import { customFeedUrl, parseFeedArea, type CustomFeedFilters } from '../feeds'

const NONE: CustomFeedFilters = {
  region: '',
  province: '',
  municipality: '',
  cause: '',
  vegetation: '',
  minArea: '',
}

describe('customFeedUrl', () => {
  it('gives the feed of all fires without filters', () => {
    expect(customFeedUrl(NONE)).toBe('/feeds/eigen.xml')
  })

  it('puts the filters in the address', () => {
    expect(customFeedUrl({ ...NONE, province: 'limburg', vegetation: 'heide', minArea: '1' })).toBe(
      '/feeds/eigen.xml?province=limburg&vegetation=heide&min_area=1',
    )
  })

  it('takes the most precise place: municipality before province before region', () => {
    const all = { ...NONE, region: 'flanders', province: 'limburg', municipality: 'genk' }

    expect(customFeedUrl(all)).toBe('/feeds/eigen.xml?municipality=genk')
    expect(customFeedUrl({ ...all, municipality: '' })).toBe('/feeds/eigen.xml?province=limburg')
    expect(customFeedUrl({ ...NONE, region: 'brussels' })).toBe('/feeds/eigen.xml?region=brussels')
  })

  it('leaves out an area of zero or one that is not a number', () => {
    expect(customFeedUrl({ ...NONE, minArea: '0' })).toBe('/feeds/eigen.xml')
    expect(customFeedUrl({ ...NONE, minArea: 'veel' })).toBe('/feeds/eigen.xml')
  })
})

describe('parseFeedArea', () => {
  it('reads a number with a comma or a point', () => {
    expect(parseFeedArea('2,5')).toBe(2.5)
    expect(parseFeedArea(' 2.5 ')).toBe(2.5)
  })

  it('refuses what the backend would refuse', () => {
    expect(parseFeedArea('')).toBeNull()
    expect(parseFeedArea('-1')).toBeNull()
    expect(parseFeedArea('100001')).toBeNull()
    expect(parseFeedArea('veel')).toBeNull()
  })
})
