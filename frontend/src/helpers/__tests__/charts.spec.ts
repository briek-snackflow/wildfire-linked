import { describe, expect, it } from 'vitest'
import { monthBars } from '../charts'

describe('monthBars', () => {
  it('counts the fires per month and marks the chosen month', () => {
    const fires = [
      { detected_at: '2026-04-02T10:00:00Z' },
      { detected_at: '2026-04-20T10:00:00Z' },
      { detected_at: '2026-06-01T10:00:00Z' },
      { detected_at: '2025-04-01T10:00:00Z' },
    ]

    const bars = monthBars(fires, new Date(2026, 2, 1), 4, new Date(2026, 3, 15))

    expect(bars.map((bar) => [bar.label, bar.value, bar.current])).toEqual([
      ['mrt', 0, false],
      ['apr', 2, true],
      ['mei', 0, false],
      ['jun', 1, false],
    ])
    expect(bars[1]?.name).toBe('april 2026')
  })

  it('runs over the turn of the year', () => {
    const bars = monthBars([], new Date(2025, 11, 1), 2, new Date(2026, 0, 1))

    expect(bars.map((bar) => bar.name)).toEqual(['december 2025', 'januari 2026'])
  })
})
