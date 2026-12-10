import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import { AccordionRoot } from 'reka-ui'
import { defineComponent, h, ref } from 'vue'
import FilterGroup from '../FilterGroup.vue'

function mountGroups(initial: string[], active = 0) {
  const open = ref(initial)
  const wrapper = mount(
    defineComponent({
      setup: () => () =>
        h(
          AccordionRoot,
          {
            type: 'multiple',
            modelValue: open.value,
            'onUpdate:modelValue': (value: string | string[] | undefined) => {
              open.value = Array.isArray(value) ? value : []
            },
          },
          () => [
            h(FilterGroup, { value: 'status', title: 'Status', active }, () => 'inhoud'),
            h(FilterGroup, { value: 'area', title: 'Oppervlakte' }, () => 'inhoud'),
          ],
        ),
    }),
    { attachTo: document.body },
  )

  return { wrapper, open }
}

describe('FilterGroup', () => {
  it('opens and closes with the title', async () => {
    const { wrapper } = mountGroups(['status'])
    const toggle = wrapper.find('button')

    expect(toggle.attributes('aria-expanded')).toBe('true')

    await toggle.trigger('click')

    expect(toggle.attributes('aria-expanded')).toBe('false')
  })

  it('shows how many choices are active', () => {
    const { wrapper } = mountGroups([], 2)

    expect(wrapper.find('button').text()).toContain('2 actief')
  })

  it('puts the title in a heading', () => {
    const { wrapper } = mountGroups([])

    expect(wrapper.find('h3 button').text()).toContain('Status')
  })

  it('leaves out an empty aria-controls', () => {
    const { wrapper } = mountGroups([])

    expect(wrapper.find('button').attributes('aria-controls')).toBeUndefined()
  })
})
