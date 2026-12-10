import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import AppLogo from '../AppLogo.vue'

describe('AppLogo', () => {
  it('renders the logo with an accessible name', () => {
    const wrapper = mount(AppLogo)
    const image = wrapper.find('img')

    expect(image.attributes('alt')).toBe('Belgium Wildfire Viewer')
    expect(image.attributes('src')).toBeTruthy()
  })
})
