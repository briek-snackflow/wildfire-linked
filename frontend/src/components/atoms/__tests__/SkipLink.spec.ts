import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import SkipLink from '../SkipLink.vue'

describe('SkipLink', () => {
  it('moves the focus to its target', async () => {
    const target = document.createElement('main')
    target.id = 'main'
    target.tabIndex = -1
    document.body.append(target)
    const wrapper = mount(SkipLink, {
      props: { target: 'main' },
      slots: { default: 'Naar de inhoud' },
    })

    await wrapper.find('a').trigger('click')
    await flushPromises()

    expect(wrapper.find('a').attributes('href')).toBe('#main')
    expect(document.activeElement).toBe(target)
    target.remove()
  })
})
