import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import ChartTable from '../ChartTable.vue'

describe('ChartTable', () => {
  it('shows the table of a chart only when asked', async () => {
    const wrapper = mount(ChartTable, {
      props: { caption: 'Branden per maand' },
      slots: { default: '<tbody><tr><td>mei</td><td>2</td></tr></tbody>' },
    })
    const toggle = wrapper.find('button')

    expect(toggle.text()).toBe('Toon als tabel')
    expect(wrapper.find('table').exists()).toBe(false)

    await toggle.trigger('click')

    expect(toggle.text()).toBe('Verberg de tabel')
    expect(wrapper.find('caption').text()).toBe('Branden per maand')
    expect(wrapper.find('td').text()).toBe('mei')
  })
})
