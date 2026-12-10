import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import AreaRange from '../AreaRange.vue'

const last = (calls?: unknown[][]) => calls?.[calls.length - 1]

function mountRange(min = '', max = '') {
  return mount(AreaRange, { props: { min, max }, attachTo: document.body })
}

const sliders = (wrapper: ReturnType<typeof mountRange>) => wrapper.findAll('[role="slider"]')

describe('AreaRange', () => {
  it('has two named slider thumbs and two number fields', () => {
    const wrapper = mountRange()

    expect(sliders(wrapper).map((thumb) => thumb.attributes('aria-label'))).toEqual([
      'Minimum oppervlakte',
      'Maximum oppervlakte',
    ])
    expect(wrapper.findAll('label').map((label) => label.text())).toEqual([
      'Minimum (ha)',
      'Maximum (ha)',
    ])
  })

  it('reads the values out in hectares', () => {
    const [low, high] = sliders(mountRange('2.5', ''))

    expect(low?.attributes('aria-valuetext')).toBe('2,5 ha')
    expect(high?.attributes('aria-valuetext')).toBe('1.000 ha of meer')
  })

  it('moves the minimum with the arrow keys in steps that make sense', async () => {
    const wrapper = mountRange()

    await sliders(wrapper)[0]?.trigger('keydown', { key: 'ArrowRight' })
    await sliders(wrapper)[0]?.trigger('keydown', { key: 'ArrowRight' })

    expect(last(wrapper.emitted('update:min'))).toEqual(['1'])
  })

  it('drops the maximum when the slider is at the end', async () => {
    const wrapper = mountRange('', '25')

    await sliders(wrapper)[1]?.trigger('keydown', { key: 'End' })

    expect(last(wrapper.emitted('update:max'))).toEqual([''])
  })

  it('takes a number with a comma', async () => {
    const wrapper = mountRange()
    const input = wrapper.find(`[id="${wrapper.findAll('label')[1]?.attributes('for')}"]`)

    await input.setValue('12,5')
    await input.trigger('keydown', { key: 'Enter' })

    expect(last(wrapper.emitted('update:max'))).toEqual(['12.5'])
  })
})
