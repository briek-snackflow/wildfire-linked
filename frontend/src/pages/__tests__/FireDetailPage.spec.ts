import { PiniaColada } from '@pinia/colada'
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'
import FireDetailPage from '../FireDetailPage.vue'
import { withToasts } from '@/test-utils/withToasts'

const labels = (text: string) => ({
  label_nl: text,
  label_fr: text,
  label_de: text,
  label_en: text,
})

const fire = {
  id: 1,
  case_code: 'WF000001',
  uri: 'https://wildfire.example/brand/WF000001',
  name: 'Heidebrand Kalmthout',
  detected_at: '2025-04-12T14:20:00+02:00',
  ended_at: '2025-04-12T19:45:00+02:00',
  year: 2025,
  status: 'complete',
  area_ha: '12.5',
  location: { type: 'Point', coordinates: [4.4694, 51.3939] },
  municipality: {
    id: 'kalmthout',
    name: 'Kalmthout',
    region: 'flanders',
    province: { id: 'antwerpen', name: 'Antwerpen' },
    wikidata: 'http://www.wikidata.org/entity/Q499529',
  },
  cause: {
    id: 'sigaret',
    code: 'sigaret',
    ...labels('Sigaretten'),
    parent: { id: 'menselijk', code: 'menselijk', ...labels('Menselijk') },
  },
  vegetation: { id: 'heide', name: 'Heide' },
  mentions: [
    {
      source: 'https://iemand.example/blog',
      title: 'Testblog over de heidebrand',
      received_at: '2026-12-10T09:57:29+01:00',
    },
    {
      source: 'javascript:alert(1)',
      title: 'Verdacht',
      received_at: '2026-12-11T09:00:00+01:00',
    },
  ],
}

const bareFire = {
  ...fire,
  ended_at: null,
  status: 'registered',
  municipality: { ...fire.municipality, province: null, wikidata: null },
  cause: null,
  vegetation: null,
  mentions: [],
}

const TURTLE = '<https://wildfire.example/brand/WF000001> a <https://schema.org/Event>.'

const map = {
  type: 'FeatureCollection',
  features: [
    {
      id: 1,
      properties: {
        case_code: 'WF000001',
        detected_at: '2025-04-12T14:20:00Z',
        status: 'complete',
        municipality: 'Kalmthout',
        area_ha: '12.5',
      },
    },
    {
      id: 2,
      properties: {
        case_code: 'WF000002',
        detected_at: '2025-07-03T16:05:00Z',
        status: 'found',
        municipality: 'Brecht',
        area_ha: '3',
      },
    },
    {
      id: 3,
      properties: {
        case_code: 'WF000003',
        detected_at: '2025-04-20T16:05:00Z',
        status: 'found',
        municipality: 'Mol',
        area_ha: '40',
      },
    },
    {
      id: 4,
      properties: {
        case_code: 'WF000004',
        detected_at: '2025-08-19T13:45:00Z',
        status: 'found',
        municipality: 'Lommel',
        area_ha: null,
      },
    },
  ],
}

const fetchMock = vi.fn<typeof fetch>()

function backend(data: unknown, status = 200): void {
  fetchMock.mockImplementation((input) => {
    const url = String(input)

    if (url.includes('/geojson')) return Promise.resolve(Response.json(map))
    if (url.startsWith('/brand/')) return Promise.resolve(new Response(TURTLE))
    if (status !== 200) return Promise.resolve(Response.json({ message: 'x' }, { status }))

    return Promise.resolve(Response.json({ data }))
  })
}

enableAutoUnmount(afterEach)

async function mountPage(path = '/brand/WF000001') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: { template: '<div />' } },
      { path: '/brand/:code(WF\\d{6})', name: 'fire-detail', component: FireDetailPage },
    ],
  })
  await router.push(path)
  await router.isReady()

  const wrapper = mount(withToasts(FireDetailPage), {
    global: { plugins: [createPinia(), PiniaColada, router] },
    attachTo: document.body,
  })
  await flushPromises()
  await flushPromises()

  return wrapper
}

function requested(part: string): boolean {
  return fetchMock.mock.calls.some(([input]) => String(input).includes(part))
}

function card(wrapper: Awaited<ReturnType<typeof mountPage>>, title: string) {
  const found = wrapper.findAll('.detail-card').find((item) => item.find('h2').text() === title)

  if (!found) throw new Error(`Geen kaart met de titel ${title}`)

  return found
}

describe('FireDetailPage', () => {
  beforeEach(() => {
    fetchMock.mockReset()
    vi.stubGlobal('fetch', fetchMock)
  })

  it('asks the backend for the fire with the code in the URL', async () => {
    backend(fire)
    await mountPage('/brand/WF000042')

    expect(requested('/api/v1/fire-cases/42')).toBe(true)
  })

  it('shows the name, the code, the place and the status of the fire', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const head = wrapper.find('.fire-page_head')

    expect(wrapper.find('h1').text()).toBe('Heidebrand Kalmthout')
    expect(head.text()).toContain('WF000001')
    expect(head.text()).toContain('Kalmthout, Antwerpen · Vlaanderen')
    expect(head.find('.status-badge').text()).toContain('Geblust')
  })

  it('shows the area, the date and the vegetation in the stats', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const stats = wrapper.findAll('.fire-page_stat').map((stat) => [
      stat.find('dt').text(),
      stat.find('dd').text(),
    ])

    expect(stats.map(([term]) => term)).toEqual([
      'Oppervlakte',
      'Gevonden op',
      'Dagen geleden',
      'Vegetatie',
    ])
    expect(stats[0]?.[1]).toBe('12,5 ha')
    expect(stats[1]?.[1]).toBe('12 apr 2025')
    expect(stats[3]?.[1]).toBe('Heide')
  })

  it('shows the place and the coordinates of the fire', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const text = card(wrapper, 'Locatie').text()

    expect(text).toMatch(/Gemeente\s*Kalmthout/)
    expect(text).toMatch(/Provincie\s*Antwerpen/)
    expect(text).toMatch(/Gewest\s*Vlaanderen/)
    expect(text).toContain('51.393900, 4.469400')
  })

  it('links to the municipality on Wikidata in a new window', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const link = card(wrapper, 'Locatie').find('a.fire-page_link')

    expect(link.text()).toContain('Gemeente op Wikidata')
    expect(link.text()).toContain('(opent in een nieuw venster)')
    expect(link.attributes('href')).toBe('http://www.wikidata.org/entity/Q499529')
    expect(link.attributes('target')).toBe('_blank')
    expect(link.attributes('rel')).toBe('noopener noreferrer')
  })

  it('shows when the fire began and ended, with the vegetation', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const text = card(wrapper, 'Brand').text()

    expect(text).toMatch(/Gevonden\s*12 apr 2025 om 14:20/)
    expect(text).toMatch(/Jaar\s*2025/)
    expect(text).toMatch(/Status\s*Geblust/)
    expect(text).not.toMatch(/Begin/)
    expect(text).toMatch(/Einde\s*12 apr 2025 om 19:45/)
    expect(text).toMatch(/Oppervlakte\s*12,5 ha/)
    expect(text).toMatch(/Vegetatie\s*Heide/)
  })

  it('shows the cause and its main group', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const text = card(wrapper, 'Oorzaak').text()

    expect(text).toMatch(/Oorzaak\s*Sigaretten/)
    expect(text).toMatch(/Hoofdgroep\s*Menselijk/)
  })

  it('says what is unknown instead of leaving it empty', async () => {
    backend(bareFire)
    const wrapper = await mountPage()

    expect(wrapper.find('.fire-page_place').text()).toBe('Kalmthout · Vlaanderen')
    expect(card(wrapper, 'Locatie').text()).toMatch(/Provincie\s*Onbekend/)
    expect(card(wrapper, 'Locatie').find('a.fire-page_link').exists()).toBe(false)
    expect(card(wrapper, 'Brand').text()).toMatch(/Einde\s*Onbekend/)
    expect(card(wrapper, 'Brand').text()).toMatch(/Vegetatie\s*Onbekend/)
    expect(card(wrapper, 'Oorzaak').text()).toMatch(/Oorzaak\s*Onbekend\s*Hoofdgroep\s*Onbekend/)
  })

  it('lists the sites that mention the fire', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const mentions = card(wrapper, 'Vermeldingen').findAll('.fire-page_mention')

    expect(mentions).toHaveLength(2)
    expect(mentions[0]?.text()).toContain('Testblog over de heidebrand')
    expect(mentions[0]?.text()).toContain('10 dec 2026')

    const link = mentions[0]?.find('a')
    expect(link?.attributes('href')).toBe('https://iemand.example/blog')
    expect(link?.attributes('target')).toBe('_blank')
    expect(link?.attributes('rel')).toBe('noopener noreferrer')
  })

  it('only makes a real web link of a mention clickable', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const mentions = card(wrapper, 'Vermeldingen').findAll('.fire-page_mention')

    expect(mentions[1]?.text()).toContain('Verdacht')
    expect(mentions[1]?.find('a').exists()).toBe(false)
  })

  it('says so when no site mentions the fire yet', async () => {
    backend(bareFire)
    const wrapper = await mountPage()
    const mentions = card(wrapper, 'Vermeldingen')

    expect(mentions.find('.fire-page_mentions').exists()).toBe(false)
    expect(mentions.text()).toContain('Nog geen andere sites linken naar deze brand.')
  })

  it('explains how to send a Webmention for this page', async () => {
    backend(bareFire)
    const wrapper = await mountPage()
    const text = card(wrapper, 'Vermeldingen').text()

    expect(text).toContain('/api/webmention')
    expect(text).toContain(`${window.location.origin}/brand/WF000001`)
  })

  it('shows the URI of the fire and keeps the raw data closed at first', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const linked = card(wrapper, 'Als linked data')

    expect(linked.find('code').text()).toBe('https://wildfire.example/brand/WF000001')
    expect(linked.text()).toContain('curl -H "Accept: text/turtle"')
    expect(linked.find('details').exists()).toBe(false)
    expect(requested('/brand/WF000001')).toBe(false)
  })

  it('fetches the Turtle with the right Accept header and shows it', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const linked = card(wrapper, 'Als linked data')
    const button = linked.findAll('button').find((item) => item.text() === 'Turtle')

    await button?.trigger('click')
    await flushPromises()

    const call = fetchMock.mock.calls.find(([input]) => String(input) === '/brand/WF000001')
    expect(call?.[1]).toEqual({ headers: { Accept: 'text/turtle' } })
    expect(linked.find('details summary').text()).toBe('Turtle van WF000001')
    expect(linked.find('details pre code').text()).toBe(TURTLE)
  })

  it('fetches the JSON-LD with its own Accept header', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const linked = card(wrapper, 'Als linked data')
    const button = linked.findAll('button').find((item) => item.text() === 'JSON-LD')

    await button?.trigger('click')
    await flushPromises()

    const call = fetchMock.mock.calls.find(([input]) => String(input) === '/brand/WF000001')
    expect(call?.[1]).toEqual({ headers: { Accept: 'application/ld+json' } })
    expect(linked.find('details summary').text()).toBe('JSON-LD van WF000001')
  })

  it('tells when the raw data could not be loaded', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const linked = card(wrapper, 'Als linked data')
    fetchMock.mockImplementation(() => Promise.resolve(new Response(null, { status: 500 })))

    await linked.find('button').trigger('click')
    await flushPromises()

    expect(linked.find('[role="alert"]').text()).toContain('De data kon niet geladen worden')
    expect(linked.find('details').exists()).toBe(false)
  })

  it('shows the 404 page when the fire does not exist', async () => {
    backend(null, 404)
    const wrapper = await mountPage('/brand/WF000999')

    expect(wrapper.find('h1').text()).toBe('Pagina niet gevonden')
  })

  it('shows an error when the backend fails', async () => {
    backend(null, 500)
    const wrapper = await mountPage()

    expect(wrapper.find('[role="alert"]').text()).toContain('Er ging iets mis')
  })

  it('compares the area with the other fires and counts the fires per month', async () => {
    backend(fire)
    const wrapper = await mountPage()

    expect(wrapper.text()).toContain('Groter dan 50% van de 2 andere branden')
    expect(wrapper.text()).toContain('In april 2025 waren er 2 branden in Antwerpen')
  })
})
