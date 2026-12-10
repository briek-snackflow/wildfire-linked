import type { Bar } from '@/components/molecules/BarChart.vue'
import type { FireListItem } from '@/types/fires'

function monthKey(date: Date): string {
  return `${date.getFullYear()}-${date.getMonth()}`
}

export function monthBars(
  fires: Pick<FireListItem, 'detected_at'>[],
  start: Date,
  months: number,
  highlight: Date,
): Bar[] {
  const counts = new Map<string, number>()

  for (const fire of fires) {
    const key = monthKey(new Date(fire.detected_at))
    counts.set(key, (counts.get(key) ?? 0) + 1)
  }

  return Array.from({ length: months }, (_, index) => {
    const month = new Date(start.getFullYear(), start.getMonth() + index, 1)
    const key = monthKey(month)

    return {
      key,
      label: month.toLocaleDateString('nl-BE', { month: 'short' }).replace('.', ''),
      name: month.toLocaleDateString('nl-BE', { month: 'long', year: 'numeric' }),
      value: counts.get(key) ?? 0,
      current: key === monthKey(highlight),
    }
  })
}
