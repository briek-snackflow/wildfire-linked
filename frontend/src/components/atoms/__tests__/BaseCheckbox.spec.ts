import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseCheckbox from '../BaseCheckbox.vue'

describe('BaseCheckbox', () => {
  it('is a checkbox with the label as its name', () => {
    const wrapper = mount(BaseCheckbox, { props: { label: 'Reliëf', modelValue: true } })
    const box = wrapper.find('[role="checkbox"]')

    expect(box.attributes('aria-checked')).toBe('true')
    expect(wrapper.find(`label[for="${box.attributes('id')}"]`).text()).toBe('Reliëf')
  })

  it('works with a single boolean', async () => {
    const wrapper = mount(BaseCheckbox, { props: { label: 'Reliëf', modelValue: false } })

    await wrapper.find('[role="checkbox"]').trigger('click')

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([true])
  })

  it('also toggles with a click on the label', async () => {
    const wrapper = mount(BaseCheckbox, {
      props: { label: 'Reliëf', modelValue: false },
      attachTo: document.body,
    })

    await wrapper.find('label').trigger('click')

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([true])
    expect(document.activeElement?.getAttribute('role')).toBe('checkbox')
  })

  it('does nothing when it is disabled', async () => {
    const wrapper = mount(BaseCheckbox, {
      props: { label: 'Reliëf', modelValue: false, disabled: true },
    })

    await wrapper.find('[role="checkbox"]').trigger('click')

    expect(wrapper.emitted('update:modelValue')).toBeUndefined()
  })
})
