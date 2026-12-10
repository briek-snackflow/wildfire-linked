import type { SelectOption } from '@/types/filters'
import type { Labels } from '@/types/fireDetail'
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

export function isWebLink(url?: string | null): url is string {
  return /^https?:\/\//i.test(url ?? '')
}
