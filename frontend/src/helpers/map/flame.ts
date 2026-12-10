import type { FireStatus } from '@/types/filters'

export const FLAME_COLORS: Record<FireStatus, { fill: string; stroke: string; core: string }> = {
  found: { fill: '#facc15', stroke: '#854d0e', core: '#fef9c3' },
  registered: { fill: '#f97316', stroke: '#7c2d12', core: '#ffedd5' },
  complete: { fill: '#dc2626', stroke: '#7f1d1d', core: '#fee2e2' },
}

export const FLAME_STATUSES = Object.keys(FLAME_COLORS) as FireStatus[]

// Onderaan vast, zoals een speld: het punt is de plek van de brand.
export const FLAME_ANCHOR: [number, number] = [0.5, 26 / 27]

// In het midden: voor gasten staat het vlammetje in het midden van de publieke zone.
export const FLAME_ANCHOR_CENTER: [number, number] = [0.5, 0.5]

const OUTER =
  'M12 2C14 7 20 10 20 19a8 8 0 0 1-16 0c0-4.5 2.5-7.5 4.5-9.5.3 2.5 1.3 4 2.5 4.5C10.5 10 10.5 5.5 12 2Z'
const CORE =
  'M12 15c1 2.5 4 4 4 7.5a4 4 0 0 1-8 0c0-2 1.5-3.5 2.5-4.5.2 1.2.7 1.8 1.5 2-.4-1.5-.6-3.3 0-5Z'

export function flameSvg(status: FireStatus): string {
  const { fill, stroke, core } = FLAME_COLORS[status]

  return [
    '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="21" viewBox="3 1 18 27">',
    `<path d="${OUTER}" fill="${fill}" stroke="${stroke}" stroke-width="1.25" stroke-linejoin="round"/>`,
    `<path d="${CORE}" fill="${core}"/>`,
    '</svg>',
  ].join('')
}

export function flameDataUri(status: FireStatus): string {
  return `data:image/svg+xml;charset=utf-8,${encodeURIComponent(flameSvg(status))}`
}
