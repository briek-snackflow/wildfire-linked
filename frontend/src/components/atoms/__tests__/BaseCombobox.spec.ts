import { afterEach, describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import BaseCombobox from '../BaseCombobox.vue'

const last = (calls?: unknown[][]) => calls?.[calls.length - 1]

const options = [
  { value: '', label: 'Alle gemeenten' },
  { value: '1', label: 'Genk' },
  { value: '2', label: 'Mol' },
]

const mounted: { unmount: () => void }[] = []

afterEach(() => {
  mounted.splice(0).forEach((wrapper) => wrapper.unmount())
})

function mountBox(modelValue = '') {
  const wrapper = mount(BaseCombobox, { props: { options, modelValue }, attachTo: document.body })
  mounted.push(wrapper)

  return wrapper
}

const optionTexts = () =>
  [...document.body.querySelectorAll('[role="option"]')].map((item) => item.textContent?.trim())

describe('BaseCombobox', () => {
  it('shows the chosen option in the field', () => {
    expect(mountBox('2').find('input').element.value).toBe('Mol')
    expect(mountBox().find('input').element.value).toBe('Alle gemeenten')
  })

  it('filters the list while typing', async () => {
    const wrapper = mountBox()
    const input = wrapper.find('input')

    await input.setValue('Ge')
    await flushPromises()

    expect(optionTexts()).toContain('Genk')
    expect(optionTexts()).not.toContain('Mol')
  })

  it('chooses an option and gives back its value', async () => {
    const wrapper = mountBox()

    await wrapper.find('input').trigger('keydown', { key: 'ArrowDown' })
    await flushPromises()
    document.body.querySelector<HTMLElement>('[role="option"]:nth-child(3)')?.click()
    await flushPromises()

    expect(last(wrapper.emitted('update:modelValue'))).toEqual(['2'])
  })

  it('gives back an empty value for the first option', async () => {
    const wrapper = mountBox('1')

    await wrapper.find('input').trigger('keydown', { key: 'ArrowDown' })
    await flushPromises()
    document.body.querySelector<HTMLElement>('[role="option"]')?.click()
    await flushPromises()

    expect(last(wrapper.emitted('update:modelValue'))).toEqual([''])
  })

  it('leaves out an empty aria-controls while closed', () => {
    const wrapper = mountBox()

    expect(wrapper.find('input').attributes('aria-controls')).toBeUndefined()
  })
})
