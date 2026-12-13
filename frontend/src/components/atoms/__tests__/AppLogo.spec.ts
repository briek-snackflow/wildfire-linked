import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import AppLogo from '../AppLogo.vue'

describe('AppLogo', () => {
  it('shows the name as text, so a screen reader reads it', () => {
    const wrapper = mount(AppLogo)

    expect(wrapper.text()).toBe('Wildfire Cases Linked')
  })

  it('hides the drawing from a screen reader', () => {
    expect(mount(AppLogo).find('svg').attributes('aria-hidden')).toBe('true')
  })
})
