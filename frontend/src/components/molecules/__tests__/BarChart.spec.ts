import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import BarChart from '../BarChart.vue'

const bars = [
  { key: 'a', label: 'jan', name: 'januari 2026', value: 2 },
  { key: 'b', label: 'feb', name: 'februari 2026', value: 0 },
  { key: 'c', label: 'mrt', name: 'maart 2026', value: 7, current: true },
]

function mountChart() {
  return mount(BarChart, {
    props: {
      bars,
      summary: '9 branden.',
      caption: 'Branden per maand',
      column: 'Maand',
      unit: 'branden',
      currentNote: 'deze maand',
    },
  })
}

describe('BarChart', () => {
  it('draws a bar per month, without a bar for zero, and names the chart by its summary', () => {
    const wrapper = mountChart()

    expect(wrapper.findAll('.bar-chart_bar')).toHaveLength(2)
    expect(wrapper.find('.bar-chart_bar--current title').text()).toBe('maart 2026: 7 branden')
    expect(wrapper.find('svg').attributes('aria-labelledby')).toBe(
      wrapper.find('.bar-chart_summary').attributes('id'),
    )
  })

  it('ends the axis on a round number above the highest bar', () => {
    const ticks = mountChart()
      .findAll('text.bar-chart_tick')
      .map((tick) => tick.text())

    expect(ticks.slice(0, 4)).toEqual(['0', '3', '6', '9'])
  })

  it('has the same numbers in a table', async () => {
    const wrapper = mountChart()

    await wrapper.find('.chart-table_toggle').trigger('click')

    expect(
      wrapper
        .findAll('tbody tr')
        .map((row) => row.findAll('td').map((cell) => cell.text().replace(/\s+/g, ' '))),
    ).toEqual([
      ['januari 2026', '2'],
      ['februari 2026', '0'],
      ['maart 2026 (deze maand)', '7'],
    ])
  })
})
