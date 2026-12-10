import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import FireDetailMap from '../FireDetailMap.vue'
import type { FireDetail } from '@/types/fireDetail'

const fire: FireDetail = {
  id: 1,
  case_code: 'WF000001',
  uri: 'https://wildfire.example/brand/WF000001',
  name: 'Heidebrand Kalmthout',
  detected_at: '2025-04-12T14:20:00+02:00',
  ended_at: null,
  year: 2025,
  status: 'registered',
  area_ha: '12.5',
  location: { type: 'Point', coordinates: [4.4, 51.4] },
  municipality: {
    id: 'kalmthout',
    name: 'Kalmthout',
    region: 'flanders',
    province: null,
    wikidata: null,
  },
  cause: null,
  vegetation: null,
  mentions: [],
}

describe('FireDetailMap', () => {
  it('shows a map of the fire that you can use with the keyboard and zoom buttons', () => {
    const wrapper = mount(FireDetailMap, { props: { fire } })
    const map = wrapper.find('[role="application"]')

    expect(map.attributes('tabindex')).toBe('0')
    expect(map.attributes('aria-label')).toContain('Kaart van brand WF000001')
    expect(wrapper.find('[aria-label="Inzoomen"]').exists()).toBe(true)
    expect(wrapper.find('[aria-label="Uitzoomen"]').exists()).toBe(true)
  })
})
