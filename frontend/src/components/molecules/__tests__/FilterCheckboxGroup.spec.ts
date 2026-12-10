import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FilterCheckboxGroup from '../FilterCheckboxGroup.vue'

const options = [
  { value: 'flanders', label: 'Vlaanderen' },
  { value: 'brussels', label: 'Brussel' },
]

describe('FilterCheckboxGroup', () => {
  it('groups the checkboxes under a legend', () => {
    const wrapper = mount(FilterCheckboxGroup, {
      props: { legend: 'Gewest', options, modelValue: [] },
    })

    expect(wrapper.find('fieldset legend').text()).toBe('Gewest')
    expect(wrapper.findAll('[role="checkbox"]')).toHaveLength(2)
  })

  it('adds a value to the list and takes it out again', async () => {
    const wrapper = mount(FilterCheckboxGroup, {
      props: { legend: 'Gewest', options, modelValue: ['brussels'] },
    })
    const [flanders, brussels] = wrapper.findAll('[role="checkbox"]')

    expect(brussels?.attributes('aria-checked')).toBe('true')

    await flanders?.trigger('click')
    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([['brussels', 'flanders']])

    await wrapper.setProps({ modelValue: ['brussels', 'flanders'] })
    await brussels?.trigger('click')
    expect(wrapper.emitted('update:modelValue')?.[1]).toEqual([['flanders']])
  })

  it('keeps every checkbox reachable with Tab', () => {
    const wrapper = mount(FilterCheckboxGroup, {
      props: { options, modelValue: [] },
    })

    expect(wrapper.find('fieldset').exists()).toBe(false)
    for (const box of wrapper.findAll('[role="checkbox"]')) {
      expect(box.attributes('tabindex')).not.toBe('-1')
    }
  })
})
