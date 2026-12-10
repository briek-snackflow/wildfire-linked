import { mount } from '@vue/test-utils'
import { describe, it, expect } from 'vitest'
import ExtinguishedFlame from '../ExtinguishedFlame.vue'

describe('ExtinguishedFlame', () => {
  it('is hidden from screen readers', () => {
    const svg = mount(ExtinguishedFlame).find('svg')

    expect(svg.attributes('aria-hidden')).toBe('true')
    expect(svg.attributes('focusable')).toBe('false')
  })

  it('draws the flame, the logs and the smoke', () => {
    const wrapper = mount(ExtinguishedFlame)

    expect(wrapper.find('.flame_fire').exists()).toBe(true)
    expect(wrapper.findAll('.flame_logs rect')).toHaveLength(2)
    expect(wrapper.findAll('.flame_wisp')).toHaveLength(3)
  })
})
