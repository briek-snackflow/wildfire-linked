import {
  CalendarDate,
  DateFormatter,
  getLocalTimeZone,
  parseDate,
  today,
} from '@internationalized/date'
import type { DateRange } from 'reka-ui'
import { PERIOD_OPTIONS } from '@/constants/filters'
import type { FireFilters } from '@/types/filters'

type Period = Pick<FireFilters, 'period' | 'year' | 'from' | 'to'>

const formatter = new DateFormatter('nl-BE', { dateStyle: 'medium' })

export function currentDay(): CalendarDate {
  return today(getLocalTimeZone())
}

function wholeYear(year: number): DateRange {
  return { start: new CalendarDate(year, 1, 1), end: new CalendarDate(year, 12, 31) }
}

function isoDay(value: string): CalendarDate | undefined {
  try {
    return value ? parseDate(value) : undefined
  } catch {
    return undefined
  }
}

export function periodRange(period: Period, now: CalendarDate = currentDay()): DateRange {
  switch (period.period) {
    case 'last30':
      return { start: now.subtract({ days: 30 }), end: now }
    case 'last90':
      return { start: now.subtract({ days: 90 }), end: now }
    case 'thisYear':
      return { start: now.set({ month: 1, day: 1 }), end: now }
    case 'lastYear':
      return wholeYear(now.year - 1)
    case 'year':
      return /^\d{4}$/.test(period.year)
        ? wholeYear(Number(period.year))
        : { start: undefined, end: undefined }
    case 'custom':
      return { start: isoDay(period.from), end: isoDay(period.to) }
    default:
      return { start: undefined, end: undefined }
  }
}

export function formatRange(range: DateRange): string {
  const zone = getLocalTimeZone()
  const start = range.start ? formatter.format(range.start.toDate(zone)) : ''
  const end = range.end ? formatter.format(range.end.toDate(zone)) : ''

  return start && end ? `${start} – ${end}` : start || end
}

export function periodLabel(period: Period): string {
  if (period.period === 'year')
    return /^\d{4}$/.test(period.year) ? `Jaar ${period.year}` : 'Alle periodes'
  if (period.period === 'custom') return formatRange(periodRange(period)) || 'Alle periodes'

  return PERIOD_OPTIONS.find((option) => option.value === period.period)?.label ?? 'Alle periodes'
}
