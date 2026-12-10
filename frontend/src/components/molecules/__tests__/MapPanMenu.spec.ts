import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import MapPanMenu from '../MapPanMenu.vue'

describe('MapPanMenu', () => {
  it('moves the map without dragging, in all four directions', async () => {
    const wrapper = mount(MapPanMenu, { attachTo: document.body })

    await wrapper.find('button').trigger('click')
    await flushPromises()

    const buttons = [...document.body.querySelectorAll<HTMLElement>('.pan_button')]
    buttons.forEach((button) => button.click())

    expect(buttons.map((button) => button.getAttribute('aria-label'))).toEqual([
      'Kaart naar boven verplaatsen',
      'Kaart naar links verplaatsen',
      'Kaart naar rechts verplaatsen',
      'Kaart naar beneden verplaatsen',
    ])
    expect(wrapper.emitted('pan')).toEqual([
      [0, 1],
      [-1, 0],
      [1, 0],
      [0, -1],
    ])
  })
})
