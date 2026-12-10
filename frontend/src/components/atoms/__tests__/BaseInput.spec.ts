import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseInput from '../BaseInput.vue'

describe('BaseInput', () => {
  it('renders a valid text input by default', () => {
    const wrapper = mount(BaseInput)
    const input = wrapper.find('input')

    expect(input.attributes('type')).toBe('text')
    expect(input.attributes('aria-invalid')).toBeUndefined()
    expect(input.classes()).not.toContain('input--invalid')
  })

  it('marks the input as invalid', () => {
    const wrapper = mount(BaseInput, { props: { type: 'email', invalid: true } })
    const input = wrapper.find('input')

    expect(input.attributes('type')).toBe('email')
    expect(input.attributes('aria-invalid')).toBe('true')
    expect(input.classes()).toContain('input--invalid')
  })

  it('syncs its value through v-model', async () => {
    const wrapper = mount(BaseInput, { props: { modelValue: 'Gent' } })
    const input = wrapper.find('input')

    expect(input.element.value).toBe('Gent')

    await input.setValue('Brugge')

    expect(wrapper.emitted('update:modelValue')).toEqual([['Brugge']])
  })
})
