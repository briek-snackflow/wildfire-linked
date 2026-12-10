import { describe, it, expect } from 'vitest'
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import FireList from '../FireList.vue'
import type { FireListItem } from '@/types/fires'

const fire: FireListItem = {
  id: 42,
  case_code: 'WF000042',
  detected_at: '2026-07-14T14:30:00+02:00',
  status: 'registered',
  municipality: { name: 'Lochristi' },
  area_ha: 12.5,
}

function mountList(fires?: FireListItem[]) {
  return mount(FireList, { props: { sort: '-detected_at', fires }, attachTo: document.body })
}

describe('FireList', () => {
  it('starts closed and shows how many fires there are', () => {
    const wrapper = mountList([fire])

    expect(wrapper.find('button').attributes('aria-expanded')).toBe('false')
    expect(wrapper.find('.fire-list_total').text()).toBe('1')
  })

  it('opens with the sorting and the fires', async () => {
    const wrapper = mountList([fire])

    await wrapper.find('button').trigger('click')

    expect(wrapper.find('button').attributes('aria-expanded')).toBe('true')
    expect(wrapper.find('label').text()).toBe('Sorteren op')
    expect(wrapper.text()).toContain('WF000042')
    expect(wrapper.text()).toContain('Lochristi')
    expect(wrapper.text()).toContain('12,5 ha')
    expect(wrapper.text()).toContain('Einde onbekend')
  })

  it('links every fire to its page with the code in the address', () => {
    const wrapper = mount(FireList, {
      props: { sort: '-detected_at', fires: [fire] },
      global: { stubs: { RouterLink: RouterLinkStub } },
    })

    expect(wrapper.getComponent(RouterLinkStub).props('to')).toEqual({
      name: 'fire-detail',
      params: { code: 'WF000042' },
    })
  })

  it('passes the chosen sorting on', async () => {
    const wrapper = mountList()

    await wrapper.find('.fire-list_toggle').trigger('click')
    await wrapper.find('[role="combobox"]').trigger('keydown', { key: 'Enter' })
    await flushPromises()
    const municipality = [...document.body.querySelectorAll('[role="option"]')].find(
      (option) => option.textContent?.trim() === 'Gemeente (A-Z)',
    )
    municipality?.dispatchEvent(new Event('pointerup', { bubbles: true }))
    await flushPromises()

    expect(wrapper.emitted('update:sort')?.[0]).toEqual(['municipality'])
  })

  it('leaves out an unknown area', () => {
    const wrapper = mountList([{ ...fire, area_ha: null }])

    expect(wrapper.text()).not.toContain(' ha')
  })

  it('says so when there are no fires', () => {
    expect(mountList().text()).toContain('nog geen branden')
  })
})
