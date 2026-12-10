import {
  parseAbsolute,
  toCalendarDateTime,
  toZoned,
  type CalendarDateTime,
  type DateValue,
} from '@internationalized/date'
import { getLength } from 'ol/sphere'
import LineString from 'ol/geom/LineString'
import type { SelectOption } from '@/types/filters'
import type { Labels, MultiPolygonGeometry } from '@/types/fireDetail'
import type { Locale } from '@/types/locale'

const DAY = 24 * 60 * 60 * 1000

export const UNKNOWN = 'Onbekend'

export function localLabel(item: Labels, locale: Locale): string {
  return item[`label_${locale}`]
}

export function optionLabel<T extends string>(
  options: SelectOption<T>[],
  value?: T | null,
  fallback = UNKNOWN,
): string {
  return options.find((option) => option.value === value)?.label ?? fallback
}

export function yesNoLabel(value?: boolean | null): string {
  if (value === true) return 'Ja'
  if (value === false) return 'Nee'

  return UNKNOWN
}

export function daysSince(iso: string, today = new Date()): number {
  return Math.max(0, Math.floor((today.getTime() - new Date(iso).getTime()) / DAY))
}

function dmsPart(value: number, positive: string, negative: string): string {
  const absolute = Math.abs(value)
  const degrees = Math.floor(absolute)
  const minutes = Math.floor((absolute - degrees) * 60)
  const seconds = ((absolute - degrees) * 60 - minutes) * 60

  return `${degrees}°${String(minutes).padStart(2, '0')}′${seconds.toFixed(1).padStart(4, '0')}″${value < 0 ? negative : positive}`
}

export function toDms([longitude, latitude]: [number, number]): string {
  return `${dmsPart(latitude, 'N', 'Z')} ${dmsPart(longitude, 'O', 'W')}`
}

export function toDecimal([longitude, latitude]: [number, number]): string {
  return `${latitude.toFixed(6)}, ${longitude.toFixed(6)}`
}

export function openStreetMapUrl([longitude, latitude]: [number, number]): string {
  return `https://www.openstreetmap.org/?mlat=${latitude}&mlon=${longitude}#map=16/${latitude}/${longitude}`
}

export function perimeterLengthKm(geometry: MultiPolygonGeometry): number {
  const meters = geometry.coordinates
    .flatMap((polygon) => polygon)
    .reduce(
      (total, ring) => total + getLength(new LineString(ring), { projection: 'EPSG:4326' }),
      0,
    )

  return meters / 1000
}

export function isWebLink(url?: string | null): url is string {
  return /^https?:\/\//i.test(url ?? '')
}

export function photoUrl(path: string): string {
  if (path.startsWith('/') || isWebLink(path)) return path

  return `/storage/${path}`
}

const PRECIPITATION_HOURS: Record<number, number> = {
  1: 6,
  2: 12,
  3: 18,
  4: 24,
  5: 1,
  6: 2,
  7: 3,
  8: 9,
  9: 15,
}

export function precipitationHours(range: number | null): number | null {
  return range === null ? null : (PRECIPITATION_HOURS[range] ?? null)
}

export function windUnit(code: number | null): string {
  return code === 3 || code === 4 ? 'knopen' : 'm/s'
}

const ZONE = 'Europe/Brussels'

export function toLocalDateTime(iso?: string | null): CalendarDateTime | undefined {
  return iso ? toCalendarDateTime(parseAbsolute(iso, ZONE)) : undefined
}

export function toIsoString(value?: DateValue | null): string | null {
  return value ? toZoned(value, ZONE).toAbsoluteString() : null
}
