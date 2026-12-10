import { flushPromises, mount } from '@vue/test-utils'
import { describe, it, expect, vi } from 'vitest'
import FeedsPage from '../FeedsPage.vue'

// De lijst zoals de backend ze geeft (GET /api/v1/feeds).
const feeds = [
  { group: 'alle', title: 'Alle natuurbranden', url: '/feeds/alle.xml' },
  { group: 'provincie', title: 'Natuurbranden in Limburg', url: '/feeds/provincie/limburg.xml' },
  { group: 'vegetatie', title: 'Natuurbranden: Heide', url: '/feeds/vegetatie/heide.xml' },
]

async function mountPage(response: Response = Response.json({ data: feeds })) {
  vi.stubGlobal('fetch', vi.fn<typeof fetch>().mockResolvedValue(response))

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
      'Per provincie',
      'Per vegetatie',
    ])
    expect(groups[1]?.text()).toContain('Natuurbranden in Limburg')
  })

  it('links to the XML file and shows the full address to copy', async () => {
    const wrapper = await mountPage()
    const link = wrapper.find('a[href="/feeds/provincie/limburg.xml"]')

    expect(link.attributes('type')).toBe('application/rss+xml')
    expect(wrapper.text()).toContain(`${window.location.origin}/feeds/provincie/limburg.xml`)
  })

  it('says so when the feeds cannot be loaded', async () => {
    const wrapper = await mountPage(new Response(null, { status: 503 }))

    expect(wrapper.find('.feeds_error').exists()).toBe(true)
  })
})
