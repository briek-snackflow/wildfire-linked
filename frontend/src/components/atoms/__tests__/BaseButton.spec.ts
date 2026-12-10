import { describe, it, expect } from 'vitest'
import { mount, RouterLinkStub } from '@vue/test-utils'
import BaseButton from '../BaseButton.vue'

describe('BaseButton', () => {
  it('renders a primary, medium button by default', () => {
    const wrapper = mount(BaseButton, { slots: { default: 'Zoeken' } })
    const button = wrapper.find('button')

    expect(button.text()).toBe('Zoeken')
    expect(button.attributes('type')).toBe('button')
    expect(button.classes()).toContain('button--primary')
    expect(button.classes()).toContain('button--md')
    expect(button.attributes('disabled')).toBeUndefined()
  })

  it('applies the given variant, size, type and disabled state', () => {
    const wrapper = mount(BaseButton, {
      props: { variant: 'secondary', size: 'lg', type: 'submit', disabled: true },
    })
    const button = wrapper.find('button')

    expect(button.attributes('type')).toBe('submit')
    expect(button.classes()).toContain('button--secondary')
    expect(button.classes()).toContain('button--lg')
    expect(button.attributes('disabled')).toBeDefined()
  })

  it('emits click events', async () => {
    const wrapper = mount(BaseButton)

    await wrapper.find('button').trigger('click')

    expect(wrapper.emitted('click')).toHaveLength(1)
  })

  it('becomes a link in the same style when it gets a route', () => {
    const wrapper = mount(BaseButton, {
      props: { to: '/', variant: 'secondary' },
      slots: { default: 'Naar de kaart' },
      global: { stubs: { RouterLink: RouterLinkStub } },
    })
    const link = wrapper.findComponent(RouterLinkStub)

    expect(wrapper.find('button').exists()).toBe(false)
    expect(link.props('to')).toBe('/')
    expect(link.text()).toBe('Naar de kaart')
    expect(link.classes()).toEqual(['button', 'button--secondary', 'button--md'])
  })
})
