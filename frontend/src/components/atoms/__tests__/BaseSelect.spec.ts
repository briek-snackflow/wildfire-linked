import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import BaseSelect from '../BaseSelect.vue'

const options = [
  { value: '', label: 'Alle provincies' },
  { value: 'b', label: 'Limburg' },
]

function mountSelect(modelValue = '') {
  return mount(BaseSelect, {
    props: { options, modelValue },
    attrs: { id: 'filter-province' },
    attachTo: document.body,
  })
}

async function open(wrapper: ReturnType<typeof mountSelect>) {
  await wrapper.find('[role="combobox"]').trigger('keydown', { key: 'Enter' })
  await flushPromises()

  return [...document.body.querySelectorAll<HTMLElement>('[role="option"]')]
}

describe('BaseSelect', () => {
  it('shows the chosen option on the button, also the empty one', async () => {
    expect(mountSelect().find('[role="combobox"]').text()).toBe('Alle provincies')
    expect(mountSelect('b').find('[role="combobox"]').text()).toBe('Limburg')
  })

  it('puts the id on the button, so a label points to it', () => {
    expect(mountSelect().find('[role="combobox"]').attributes('id')).toBe('filter-province')
  })

  it('opens with the keyboard and lists all options', async () => {
    const wrapper = mountSelect()
    const choices = await open(wrapper)

    expect(wrapper.find('[role="combobox"]').attributes('aria-expanded')).toBe('true')
    expect(choices.map((choice) => choice.textContent?.trim())).toEqual([
      'Alle provincies',
      'Limburg',
    ])
  })

  it('passes the chosen option on', async () => {
    const wrapper = mountSelect()
    const choices = await open(wrapper)

    choices[1]?.dispatchEvent(new Event('pointerup', { bubbles: true }))
    await flushPromises()

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual(['b'])
  })

  it('turns the empty option back into an empty value', async () => {
    const wrapper = mountSelect('b')
    const choices = await open(wrapper)

    choices[0]?.dispatchEvent(new Event('pointerup', { bubbles: true }))
    await flushPromises()

    expect(wrapper.emitted('update:modelValue')?.[0]).toEqual([''])
  })
})
