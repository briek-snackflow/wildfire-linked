import { describe, it, expect } from 'vitest'
import { CalendarDate } from '@internationalized/date'
import { formatRange, periodLabel, periodRange } from '@/helpers/period'
import type { PeriodPreset } from '@/types/filters'

const now = new CalendarDate(2026, 11, 17)
const period = (
  value: PeriodPreset,
  extra: { year?: string; from?: string; to?: string } = {},
) => ({
  period: value,
  year: extra.year ?? '',
  from: extra.from ?? '',
  to: extra.to ?? '',
})

describe('period', () => {
  it('turns a preset into a range of days', () => {
    expect(periodRange(period('last30'), now).start?.toString()).toBe('2026-10-18')
    expect(periodRange(period('thisYear'), now).start?.toString()).toBe('2026-01-01')
    expect(periodRange(period('lastYear'), now).end?.toString()).toBe('2025-12-31')
    expect(periodRange(period('year', { year: '2019' }), now).start?.toString()).toBe('2019-01-01')
    expect(periodRange(period('all'), now).start).toBeUndefined()
  })

  it('reads a chosen range and ignores a broken date', () => {
    const range = periodRange(period('custom', { from: '2026-07-01', to: 'gisteren' }), now)

    expect(range.start?.toString()).toBe('2026-07-01')
    expect(range.end).toBeUndefined()
  })

  it('names the period in Dutch', () => {
    expect(periodLabel(period('last90'))).toBe('Laatste 90 dagen')
    expect(periodLabel(period('year', { year: '2019' }))).toBe('Jaar 2019')
    expect(periodLabel(period('year', { year: '19' }))).toBe('Alle periodes')
    expect(periodLabel(period('custom', { from: '2026-07-01', to: '2026-07-14' }))).toBe(
      '1 jul 2026 – 14 jul 2026',
    )
  })

  it('formats half a range too', () => {
    expect(formatRange({ start: new CalendarDate(2026, 7, 1), end: undefined })).toBe('1 jul 2026')
  })
})
