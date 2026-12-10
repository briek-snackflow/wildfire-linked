import { describe, it, expect } from 'vitest'
import { activeFilterCount, emptyFilters, filterQuery } from '../filters'

describe('activeFilterCount', () => {
  it('counts nothing for the default filters', () => {
    expect(activeFilterCount(emptyFilters())).toBe(0)
  })

  it('does not count the sorting, because that hides no fires', () => {
    expect(activeFilterCount({ ...emptyFilters(), sort: '-area_ha' })).toBe(0)
  })

  it('counts a chosen cause', () => {
    expect(activeFilterCount({ ...emptyFilters(), cause: 'menselijk' })).toBe(1)
  })

  it('counts a chosen vegetation', () => {
    expect(activeFilterCount({ ...emptyFilters(), vegetation: 'heide' })).toBe(1)
  })

  it('counts every changed filter once', () => {
    const filters = {
      ...emptyFilters(),
      period: 'last30' as const,
      regions: ['flanders' as const, 'brussels' as const],
      minArea: '1',
      maxArea: '5',
    }

    expect(activeFilterCount(filters)).toBe(3)
  })
})

describe('filterQuery', () => {
  const today = new Date(2026, 6, 14, 12)
  const params = (filters = emptyFilters()) => new URLSearchParams(filterQuery(filters, today))

  it('sends no query by default, so all fires are shown', () => {
    expect(filterQuery(emptyFilters(), today)).toBe('')
  })

  it('translates every period to a year or to dates', () => {
    expect(params({ ...emptyFilters(), period: 'last30' }).get('from')).toBe('2026-06-14')
    expect(params({ ...emptyFilters(), period: 'last90' }).get('from')).toBe('2026-04-15')
    expect(params({ ...emptyFilters(), period: 'thisYear' }).get('year')).toBe('2026')
    expect(params({ ...emptyFilters(), period: 'lastYear' }).get('year')).toBe('2025')
    expect(params({ ...emptyFilters(), period: 'year', year: '2025' }).get('year')).toBe('2025')

    const custom = params({
      ...emptyFilters(),
      period: 'custom',
      from: '2026-01-01',
      to: '2026-03-31',
    })
    expect(custom.get('from')).toBe('2026-01-01')
    expect(custom.get('to')).toBe('2026-03-31')
  })

  it('waits for a complete year', () => {
    expect(filterQuery({ ...emptyFilters(), period: 'year', year: '202' }, today)).toBe('')
  })

  it('sends every chosen region', () => {
    const query = params({ ...emptyFilters(), regions: ['flanders', 'wallonia'] })

    expect(query.getAll('region[]')).toEqual(['flanders', 'wallonia'])
  })

  it('sends the chosen place, cause and vegetation by the last part of their URI', () => {
    const query = params({
      ...emptyFilters(),
      province: 'limburg',
      municipality: 'genk',
      cause: 'sigaret',
      vegetation: 'heide',
    })

    expect(query.get('province')).toBe('limburg')
    expect(query.get('municipality')).toBe('genk')
    expect(query.get('cause')).toBe('sigaret')
    expect(query.get('vegetation')).toBe('heide')
  })

  it('accepts an area with a comma and ignores what is not a number', () => {
    expect(params({ ...emptyFilters(), minArea: '2,5', maxArea: ' 100 ' }).get('min_area')).toBe(
      '2.5',
    )
    expect(params({ ...emptyFilters(), minArea: '2,5', maxArea: ' 100 ' }).get('max_area')).toBe(
      '100',
    )
    expect(params({ ...emptyFilters(), minArea: 'veel', maxArea: '-3' }).has('min_area')).toBe(
      false,
    )
    expect(params({ ...emptyFilters(), minArea: 'veel', maxArea: '-3' }).has('max_area')).toBe(
      false,
    )
  })

  it('leaves the sorting out', () => {
    expect(filterQuery({ ...emptyFilters(), sort: '-area_ha' }, today)).toBe('')
  })
})
