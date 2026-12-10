import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import StatusBadge from '../StatusBadge.vue'
import { FLAME_COLORS } from '@/helpers/map/flame'

describe('StatusBadge', () => {
  it('shows the status with the flame in the colour of the map', () => {
    const badge = mount(StatusBadge, { props: { status: 'found' } }).find('.status-badge')

    expect(badge.text()).toBe('Status: Te bevestigen')
    expect(badge.find('img').attributes('alt')).toBe('')
    expect(badge.attributes('style')).toContain(FLAME_COLORS.found.core)
  })
})
