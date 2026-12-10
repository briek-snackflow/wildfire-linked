import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FireAreaComparison from '../FireAreaComparison.vue'
import type { FireListItem } from '@/types/fires'

function fire(id: number, area: number | null): FireListItem {
  return {
    id,
    case_code: `BE${id}`,
    detected_at: '2026-05-01T10:00:00Z',
    status: 'found',
    municipality: { name: 'Mol' },
    area_ha: area,
  }
}

const fires = [fire(1, 10), fire(2, 1), fire(3, 2), fire(4, 50), fire(5, null)]

describe('FireAreaComparison', () => {
  it('says how many fires are smaller and marks this fire in the chart', () => {
    const wrapper = mount(FireAreaComparison, { props: { fireId: 1, area: 10, fires } })

    expect(wrapper.text()).toContain('Groter dan 67% van de 3 andere branden')
    expect(wrapper.findAll('.comparison_dot')).toHaveLength(3)
    expect(wrapper.find('.comparison_own title').text()).toBe('Deze brand: 10 ha')
    expect(wrapper.find('svg').attributes('aria-labelledby')).toBe(
      wrapper.find('.comparison_summary').attributes('id'),
    )
  })

  it('says so when the area of this fire is unknown', () => {
    const wrapper = mount(FireAreaComparison, { props: { fireId: 5, area: null, fires } })

    expect(wrapper.text()).toContain('Van deze brand is de oppervlakte niet gekend.')
    expect(wrapper.find('.comparison_own').exists()).toBe(false)
  })

  it('lists the areas from big to small in the table', async () => {
    const wrapper = mount(FireAreaComparison, { props: { fireId: 1, area: 10, fires } })

    await wrapper.find('.chart-table_toggle').trigger('click')

    const rows = wrapper.findAll('tbody tr')
    expect(rows.map((row) => row.find('td').text())).toEqual([
      'BE4',
      'BE1 (deze brand)',
      'BE3',
      'BE2',
    ])
    expect(rows[1]?.classes()).toContain('is-current')
  })
})
