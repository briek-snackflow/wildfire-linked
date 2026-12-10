import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FireDetailMap from '../FireDetailMap.vue'
import type { FireDetail } from '@/types/fireDetail'

const fire: FireDetail = {
  id: 1,
  case_code: 'BE259001',
  detected_at: '2025-04-12T14:20:00Z',
  year: 2025,
  status: 'complete',
  is_management_fire: false,
  municipality: {
    id: 'kalmthout',
    name: 'Kalmthout',
    region: 'flanders',
    province: null,
    emergency_zone: null,
  },
  assessment: null,
  characteristics: [],
  sources: [],
  public_area: { center: { type: 'Point', coordinates: [4.4, 51.4] }, radius_m: 3000 },
}

describe('FireDetailMap', () => {
  it('shows a map of the fire that you can use with the keyboard and zoom buttons', () => {
    const wrapper = mount(FireDetailMap, { props: { fire } })
    const map = wrapper.find('[role="application"]')

    expect(map.attributes('tabindex')).toBe('0')
    expect(map.attributes('aria-label')).toContain('Kaart van brand BE259001')
    expect(wrapper.find('[aria-label="Inzoomen"]').exists()).toBe(true)
    expect(wrapper.find('[aria-label="Uitzoomen"]').exists()).toBe(true)
  })
})
