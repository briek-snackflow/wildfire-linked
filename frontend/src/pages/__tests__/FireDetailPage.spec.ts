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
      summary: '<img src=x onerror=alert(1)> gewone tekst',
      author: { name: 'Iemand', url: 'javascript:alert(2)', photo: 'data:image/png;base64,AAAA' },
    },
    {
      source: 'https://blog.example/overzicht',
      title: 'Rook boven de heide',
      received_at: '2026-12-11T10:00:00+01:00',
      summary: 'Ik zag gisteren rook boven de heide.',
      published_at: '2026-12-09T18:00:00+01:00',
      permalink: 'https://blog.example/2026/rook',
      author: {
        name: 'Jan Peeters',
        url: 'https://jan.example/',
        photo: 'https://jan.example/jan.jpg',
      },
    },
  ],
  links: ['https://krant.example/artikel/', 'javascript:alert(3)'],
}

const bareFire = {
  ...fire,
  ended_at: null,
  status: 'registered',
  municipality: { ...fire.municipality, province: null, wikidata: null },
  cause: null,
  vegetation: null,
  mentions: [],
  links: [],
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
    // De graaf, Wikidata en de route hebben eigen tests.
    if (url.endsWith('/graph') || url.endsWith('/wikidata') || url.endsWith('/route')) {
      return Promise.resolve(Response.json({ message: 'x' }, { status: 404 }))
    }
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

  it('points a feed reader to the feeds of the municipality and the province', async () => {
    backend({
      ...fire,
      feeds: [
        { title: 'Natuurbranden in Antwerpen', url: '/feeds/provincie/antwerpen.xml' },
        { title: 'Natuurbranden in Kalmthout', url: '/feeds/gemeente/kalmthout.xml' },
      ],
    })
    const wrapper = await mountPage()
    const links = () =>
      [...document.head.querySelectorAll('link[rel="alternate"][type="application/rss+xml"]')].map(
        (link) => [link.getAttribute('title'), link.getAttribute('href')],
      )

    expect(links()).toEqual([
      ['Natuurbranden in Antwerpen', '/feeds/provincie/antwerpen.xml'],
      ['Natuurbranden in Kalmthout', '/feeds/gemeente/kalmthout.xml'],
    ])

    // Op een andere pagina horen die links er niet meer.
    wrapper.unmount()
    expect(links()).toEqual([])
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
    const stats = wrapper
      .findAll('.fire-page_stat')
      .map((stat) => [stat.find('dt').text(), stat.find('dd').text()])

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

    expect(mentions).toHaveLength(3)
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

  it('shows what the source tells with microformats: snippet, author, photo and date', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const mention = card(wrapper, 'Vermeldingen').findAll('.fire-page_mention')[2]

    // De titel linkt naar het vaste adres van het bericht, niet naar de overzichtspagina.
    expect(mention?.find('a.fire-page_link').attributes('href')).toBe(
      'https://blog.example/2026/rook',
    )
    expect(mention?.find('.fire-page_mention-summary').text()).toBe(
      'Ik zag gisteren rook boven de heide.',
    )

    const author = mention?.find('.fire-page_mention-author a')
    expect(author?.text()).toContain('Jan Peeters')
    expect(author?.attributes('href')).toBe('https://jan.example/')
    expect(author?.attributes('rel')).toBe('noopener noreferrer')

    const photo = mention?.find('img')
    expect(photo?.attributes()).toMatchObject({
      src: 'https://jan.example/jan.jpg',
      alt: 'Foto van Jan Peeters',
      loading: 'lazy',
      referrerpolicy: 'no-referrer',
    })

    const times = mention?.findAll('time').map((time) => [time.attributes('datetime'), time.text()])
    expect(times).toEqual([
      ['2026-12-09T18:00:00+01:00', '9 dec 2026'],
      ['2026-12-11T10:00:00+01:00', '11 dec 2026'],
    ])
  })

  it('shows a mention without microformats as before: title and date only', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const mention = card(wrapper, 'Vermeldingen').findAll('.fire-page_mention')[0]

    expect(mention?.find('.fire-page_mention-summary').exists()).toBe(false)
    expect(mention?.find('.fire-page_mention-author').exists()).toBe(false)
    expect(mention?.find('img').exists()).toBe(false)
    expect(mention?.findAll('time')).toHaveLength(1)
  })

  it('never renders HTML, a script link or a strange image from a mention', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const mention = card(wrapper, 'Vermeldingen').findAll('.fire-page_mention')[1]

    // De tekst staat er letterlijk, als tekst. Er is geen echt <img> van gemaakt.
    expect(mention?.find('.fire-page_mention-summary').text()).toBe(
      '<img src=x onerror=alert(1)> gewone tekst',
    )
    expect(mention?.find('img').exists()).toBe(false)
    expect(mention?.find('a').exists()).toBe(false)
    expect(mention?.find('.fire-page_mention-author').text()).toBe('Door Iemand')
  })

  it('lists the pages on other sites about the fire, web links only', async () => {
    backend(fire)
    const wrapper = await mountPage()
    const links = card(wrapper, 'Meer over deze brand').findAll('a')

    expect(links).toHaveLength(1)
    expect(links[0]?.attributes('href')).toBe('https://krant.example/artikel/')
    expect(links[0]?.attributes('rel')).toBe('noopener noreferrer')
    expect(links[0]?.text()).toContain('krant.example/artikel')
  })

  it('has no card for other sites when the fire has no links', async () => {
    backend(bareFire)
    const wrapper = await mountPage()
    const titles = wrapper.findAll('.detail-card h2').map((title) => title.text())

    expect(titles).not.toContain('Meer over deze brand')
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

  it('shows the fastest fire station and the stations it was compared with', async () => {
    backend(fire)
    const answer = fetchMock.getMockImplementation()!
    fetchMock.mockImplementation((input, init) =>
      String(input).endsWith('/route')
        ? Promise.resolve(
            Response.json({
              station: {
                uri: 'https://wildfire.example/post/lommel',
                name: 'Brandweerpost Lommel',
                coordinates: [5.313, 51.23],
              },
              route: {
                duration: 1140,
                distance: 16234,
                geometry: {
                  type: 'LineString',
                  coordinates: [
                    [5.313, 51.23],
                    [5.34, 51.13],
                  ],
                },
              },
              candidates: [
                { name: 'Brandweerpost Lommel', duration: 1140, distance: 16234 },
                { name: 'Brandweerpost Hasselt', duration: 1500, distance: 21000 },
              ],
            }),
          )
        : answer(input, init),
    )
    const wrapper = await mountPage()

    expect(wrapper.find('.fire-page_route').text()).toBe(
      'Snelste post: Brandweerpost Lommel, 19 min rijden (16,2 km).',
    )
    expect(wrapper.findAll('.fire-page_candidates li').map((item) => item.text())).toEqual([
      'Brandweerpost Lommel: 19 min (16,2 km)',
      'Brandweerpost Hasselt: 25 min (21 km)',
    ])
  })

  it('says so when the route cannot be worked out', async () => {
    backend(fire)
    const wrapper = await mountPage()

    expect(wrapper.text()).toContain('De route van de brandweer kon niet berekend worden.')
  })
})
