import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseRadioGroup from '../BaseRadioGroup.vue'

const options = [
  { value: 'canvas', label: 'Grijs', hint: 'Rustig' },
  { value: 'satellite', label: 'Satelliet' },
]

function mountGroup() {
  return mount(BaseRadioGroup, {
    props: { label: 'Ondergrond', options, modelValue: 'canvas' },
    attachTo: document.body,
  })
}

describe('BaseRadioGroup', () => {
  it('is a named group of radio buttons', () => {
    const wrapper = mountGroup()
    const group = wrapper.find('[role="radiogroup"]')

    expect(wrapper.find(`#${group.attributes('aria-labelledby')}`).text()).toBe('Ondergrond')
    expect(wrapper.findAll('[role="radio"]')).toHaveLength(2)
    expect(wrapper.find('[role="radio"][aria-checked="true"]').attributes('value')).toBe('canvas')
  })

  it('chooses an option with a click on the dot or on the name', async () => {
    const wrapper = mountGroup()

    await wrapper.find('[role="radio"][value="satellite"]').trigger('click')
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['satellite'])

    await wrapper.find('label').trigger('click')
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual(['canvas'])
  })
})
