import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import BaseIconButton from '../BaseIconButton.vue'

describe('BaseIconButton', () => {
  it('has a name for screen readers', () => {
    const wrapper = mount(BaseIconButton, { props: { label: 'Inzoomen' } })
    const button = wrapper.find('button')

    expect(button.attributes('aria-label')).toBe('Inzoomen')
    expect(button.attributes('type')).toBe('button')
  })

  it('is no toggle button unless that is asked for', () => {
    const button = mount(BaseIconButton, { props: { label: 'Inzoomen' } }).find('button')

    expect(button.attributes('aria-pressed')).toBeUndefined()
    expect(button.attributes('aria-expanded')).toBeUndefined()
  })

  it('passes attributes and listeners on to the button', async () => {
    let clicks = 0
    const wrapper = mount(BaseIconButton, {
      props: { label: 'Locatie' },
      attrs: { 'aria-pressed': 'true', class: 'extra', onClick: () => clicks++ },
    })
    const button = wrapper.find('button')

    await button.trigger('click')

    expect(button.attributes('aria-pressed')).toBe('true')
    expect(button.classes()).toContain('extra')
    expect(clicks).toBe(1)
  })

  it('shows its name as a tooltip on keyboard focus', async () => {
    const wrapper = mount(BaseIconButton, {
      props: { label: 'Kaartlagen' },
      attachTo: document.body,
    })

    await wrapper.find('button').trigger('focus')
    await flushPromises()

    expect(document.body.querySelector('[role="tooltip"]')?.textContent).toContain('Kaartlagen')
  })
})
