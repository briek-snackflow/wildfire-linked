import { flushPromises, mount } from '@vue/test-utils'
import { describe, it, expect } from 'vitest'
import FeedsPage from '../FeedsPage.vue'
import { fakeApi, LOOKUPS } from '@/test-utils/fakeApi'

// De lijst zoals de backend ze geeft (GET /api/v1/feeds).
const feeds = [
  {
    group: 'alle',
    title: 'Alle natuurbranden',
    name: 'Alle natuurbranden',
    area: null,
    url: '/feeds/alle.xml',
  },
  {
    group: 'provincie',
    title: 'Natuurbranden in Limburg',
    name: 'Limburg',
    area: null,
    url: '/feeds/provincie/limburg.xml',
  },
  {
    group: 'provincie',
    title: 'Natuurbranden in Brussel',
    name: 'Brussel',
    area: null,
    url: '/feeds/gewest/brussel.xml',
  },
  {
    group: 'gemeente',
    title: 'Natuurbranden in Lommel',
    name: 'Lommel',
    area: 'Limburg',
    url: '/feeds/gemeente/lommel.xml',
  },
  {
    group: 'gemeente',
    title: 'Natuurbranden in Genk',
    name: 'Genk',
    area: 'Limburg',
    url: '/feeds/gemeente/genk.xml',
  },
  {
    group: 'gemeente',
    title: 'Natuurbranden in Watermaal-Bosvoorde',
    name: 'Watermaal-Bosvoorde',
    area: 'Brussel',
    url: '/feeds/gemeente/watermaal-bosvoorde.xml',
  },
  {
    group: 'vegetatie',
    title: 'Natuurbranden: Heide',
    name: 'Heide',
    area: null,
    url: '/feeds/vegetatie/heide.xml',
  },
]

async function mountPage(status = 200) {
  fakeApi({ '/feeds': feeds, ...LOOKUPS }, status)

  const wrapper = mount(FeedsPage)
  await flushPromises()

  return wrapper
}

describe('FeedsPage', () => {
  it('has one clear title', async () => {
    expect((await mountPage()).find('h1').text()).toBe('RSS-feeds')
  })

  it('groups the feeds by all, province and vegetation', async () => {
    const groups = (await mountPage()).findAll('.feeds_group')

    expect(groups.map((group) => group.find('h2').text())).toEqual([
      'Alle branden',
      'Per provincie en Brussel',
      'Per vegetatie',
    ])
    expect(groups[1]?.text()).toContain('Natuurbranden in Limburg')
    expect(groups[1]?.text()).toContain('Natuurbranden in Brussel')
    // De gemeenten staan apart, niet tussen de provincies.
    expect(groups[1]?.text()).not.toContain('Genk')
  })

  it('links to the XML file and shows the full address to copy', async () => {
    const wrapper = await mountPage()
    const link = wrapper.find('a[href="/feeds/provincie/limburg.xml"]')

    expect(link.attributes('type')).toBe('application/rss+xml')
    expect(wrapper.text()).toContain(`${window.location.origin}/feeds/provincie/limburg.xml`)
  })

  it('lists the municipality feeds per province, folded and sorted by name', async () => {
    const areas = (await mountPage()).findAll('details.feeds_area')

    expect(areas.map((area) => area.find('summary').text())).toEqual([
      'Brussel 1 gemeente',
      'Limburg 2 gemeenten',
    ])
    expect(areas[1]?.attributes('open')).toBeUndefined()
    expect(areas[1]?.findAll('a').map((link) => link.text())).toEqual(['Genk', 'Lommel'])
    expect(areas[1]?.find('a').attributes('href')).toBe('/feeds/gemeente/genk.xml')
    expect(areas[1]?.find('a').attributes('type')).toBe('application/rss+xml')
    expect(areas[1]?.text()).toContain(`${window.location.origin}/feeds/gemeente/genk.xml`)
  })

  it('has a form to make your own feed', async () => {
    const wrapper = await mountPage()

    expect(wrapper.find('form h2').text()).toBe('Maak je eigen feed')
    expect(wrapper.find('output').text()).toBe(`${window.location.origin}/feeds/eigen.xml`)
  })

  it('shows the account to follow in Mastodon, with the host of the site', async () => {
    const wrapper = await mountPage()

    expect(wrapper.find('#fediverse-title').text()).toBe('Volgen in Mastodon')
    expect(wrapper.find('.feeds_handle').text()).toBe(`@branden@${window.location.host}`)
  })

  it('says so when the feeds cannot be loaded', async () => {
    const wrapper = await mountPage(503)

    expect(wrapper.find('.feeds_error').exists()).toBe(true)
  })
})
