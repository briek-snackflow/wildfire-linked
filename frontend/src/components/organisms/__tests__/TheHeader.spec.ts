import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import TheHeader from '../TheHeader.vue'

describe('TheHeader', () => {
  it('links the logo to the home page', () => {
    const wrapper = mount(TheHeader)
    const link = wrapper.find('a')

    expect(link.attributes('href')).toBe('/')
    expect(link.attributes('aria-label')).toBe('Wildfire Cases Linked, naar de startpagina')
    expect(link.find('.logo').exists()).toBe(true)
  })
})
