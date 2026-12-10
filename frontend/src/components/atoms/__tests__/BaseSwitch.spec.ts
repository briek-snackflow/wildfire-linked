import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseSwitch from '../BaseSwitch.vue'

describe('BaseSwitch', () => {
  it('is a switch with the label as its name', () => {
    const wrapper = mount(BaseSwitch, { props: { label: 'Statistieken', modelValue: false } })
    const control = wrapper.find('[role="switch"]')

    expect(control.attributes('aria-checked')).toBe('false')
    expect(wrapper.find(`label[for="${control.attributes('id')}"]`).text()).toBe('Statistieken')
  })

  it('turns on with a click', async () => {
    const wrapper = mount(BaseSwitch, { props: { label: 'Statistieken', modelValue: false } })

    await wrapper.find('[role="switch"]').trigger('click')

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([true])
  })

  it('stays put when it is disabled', async () => {
    const wrapper = mount(BaseSwitch, {
      props: { label: 'Altijd aan', modelValue: true, disabled: true },
    })

    await wrapper.find('[role="switch"]').trigger('click')

    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
  })
})
