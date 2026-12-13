import { describe, it, expect } from 'vitest'
import { formatDistance, formatDuration } from '../route'

describe('formatDuration', () => {
  it('rounds to whole minutes', () => {
    expect(formatDuration(1140)).toBe('19 min')
    expect(formatDuration(29)).toBe('0 min')
  })

  it('writes hours from one hour on', () => {
    expect(formatDuration(3900)).toBe('1 u 5 min')
  })

  it('says so when there is no route', () => {
    expect(formatDuration(null)).toBe('geen route')
  })
})

describe('formatDistance', () => {
  it('writes kilometres the Belgian way', () => {
    expect(formatDistance(16234)).toBe('16,2 km')
    expect(formatDistance(null)).toBe('')
  })
})
