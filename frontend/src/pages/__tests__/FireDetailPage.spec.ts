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

const guestFire = {
  id: 1,
  case_code: 'BE259001',
  country: 'BE',
  detected_at: '2025-04-12T14:20:00.000000Z',
  year: 2025,
  status: 'complete',
  is_management_fire: true,
  municipality: {
    id: 'kalmthout',
    nis_code: '11022',
    name: 'Kalmthout',
    region: 'flanders',
    province: { id: 'antwerpen', name: 'Antwerpen' },
    emergency_zone: { id: 1, name: 'Zone Rand' },
  },
  assessment: {
    started_at: '2025-04-12T12:00:00.000000Z',
    start_time_known: true,
    ended_at: null,
    end_time_known: false,
    characteristics_status: 'assessed',
    infrastructure_damage: true,
    scorch_height_m: '2.5',
    cause_certainty: 'certain',
    registered_on: '2025-04-14',
    cause: {
      id: 'sigaret',
      code: '422',
      ...labels('Sigaretten'),
      parent: { id: 'menselijk', code: '4', ...labels('Menselijk') },
    },
  },
  characteristics: [
    {
      id: 1,
      code: 'heath',
      ...labels('Heide'),
      category: { id: 1, code: 'ecosystem', ...labels('Ecosysteem') },
    },
  ],
  sources: [
    {
      id: 1,
      published_on: '2025-04-13',
      source_type: { code: 'news', ...labels('Nieuwsartikel') },
    },
  ],
  public_area: { center: { type: 'Point', coordinates: [4.4, 51.4] }, radius_m: 3000 },
}

const exactFire = {
  ...guestFire,
  public_area: undefined,
  assessment: {
    ...guestFire.assessment,
    observations: 'Begonnen langs het wandelpad.',
    registrars: [
      { id: 2, name: 'An Claes', position: 2 },
      { id: 1, name: 'Jan Peeters', position: 1 },
    ],
  },
  sources: [
    {
      id: 1,
      title: 'Heidebrand in Kalmthout',
      url: 'https://www.example.be/artikel',
      published_on: '2025-04-13',
      source_type: { code: 'news', ...labels('Nieuwsartikel') },
    },
    {
      id: 2,
      title: 'Verdacht',
      url: 'javascript:alert(1)',
      published_on: null,
      source_type: null,
    },
  ],
  location: {
    exact_location: { type: 'Point', coordinates: [4.4694, 51.3939] },
    location_qa_status: 'ok',
    ignition_point: { type: 'Point', coordinates: [4.4712, 51.3951] },
    ignition_certainty: 'uncertain',
  },
  perimeters: [
    {
      id: 5,
      source: 'gpx',
      perimeter: {
        type: 'MultiPolygon',
        coordinates: [
          [
            [
              [4.46, 51.39],
              [4.48, 51.39],
              [4.48, 51.4],
              [4.46, 51.39],
            ],
          ],
        ],
      },
      area_ha: '12.50',
      qa_status: 'ok',
      is_current: true,
      is_too_small: false,
      created_at: '2025-04-13T08:00:00.000000Z',
    },
    {
      id: 4,
      source: 'effis',
      area_ha: '9.00',
      qa_status: 'unknown',
      is_current: false,
      is_too_small: true,
      created_at: '2025-04-12T20:00:00.000000Z',
    },
  ],
}

const map = {
  type: 'FeatureCollection',
  features: [
    {
      id: 1,
      properties: {
        case_code: 'BE259001',
        detected_at: '2025-04-12T14:20:00Z',
        status: 'complete',
        municipality: 'Kalmthout',
        area_ha: '12.5',
      },
    },
    {
      id: 2,
      properties: {
        case_code: 'BE259002',
        detected_at: '2025-07-03T16:05:00Z',
        status: 'found',
        municipality: 'Brecht',
        area_ha: '3',
      },
    },
    {
      id: 3,
      properties: {
        case_code: 'BE259003',
        detected_at: '2025-04-20T16:05:00Z',
        status: 'found',
        municipality: 'Mol',
        area_ha: '40',
      },
    },
    {
      id: 4,
      properties: {
        case_code: 'BE259004',
        detected_at: '2025-08-19T13:45:00Z',
        status: 'found',
        municipality: 'Lommel',
        area_ha: null,
      },
    },
  ],
}

const fetchMock = vi.fn<typeof fetch>()

function backend(fire: unknown, status = 200): void {
  fetchMock.mockImplementation((input) => {
    const url = String(input)

    if (url.includes('/geojson')) return Promise.resolve(Response.json(map))
    if (status !== 200) return Promise.resolve(Response.json({ message: 'x' }, { status }))

    return Promise.resolve(Response.json({ data: fire }))
  })
}

enableAutoUnmount(afterEach)

async function mountPage(path = '/branden/1') {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', name: 'home', component: { template: '<div />' } },
      { path: '/branden/:id', name: 'fire-detail', component: FireDetailPage },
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

describe('FireDetailPage', () => {
  beforeEach(() => {
    fetchMock.mockReset()
    vi.stubGlobal('fetch', fetchMock)
  })

  it('asks the backend for the fire in the URL', async () => {
    backend(exactFire)
    await mountPage('/branden/1')

    expect(requested('/api/v1/fire-cases/1')).toBe(true)
  })

  it('shows the general data of the fire', async () => {
    backend(exactFire)
    const wrapper = await mountPage()
    const text = wrapper.text()

    expect(wrapper.find('h1').text()).toBe('BE259001')
    expect(text).toContain('Kalmthout, Antwerpen · Vlaanderen')
    expect(text).toContain('Geblust')
    expect(text).toContain('Beheerbrand')
    expect(text).toContain('Zone Rand')
    expect(text).toContain('12,5 ha')
    expect(text).toContain('Infrastructuurschade')
    expect(text).toContain('Sigaretten')
    expect(text).toContain('Menselijk')
    expect(text).toContain('Heide')
  })

  it('shows the coordinates, the ignition point and the perimeters', async () => {
    backend(exactFire)
    const wrapper = await mountPage()
    const text = wrapper.text()

    expect(text).toContain('51.393900, 4.469400')
    expect(text).toContain('Ontstekingspunt')
    expect(text).toContain('51.395100, 4.471200')
    expect(text).toContain('Onzeker')
    expect(text).toContain('Ingetekend')
    expect(text).toContain('Omtrek')

    const rows = wrapper.findAll('.fire-page_table tbody tr')
    expect(rows).toHaveLength(2)
    expect(rows[0]?.text()).toContain('GPX van de overheid')
    expect(rows[0]?.classes()).toContain('is-current')
    expect(rows[1]?.text()).toContain('te klein')
  })

  it('shows the observations and the registrars in the right order', async () => {
    backend(exactFire)
    const wrapper = await mountPage()

    expect(wrapper.text()).toContain('Begonnen langs het wandelpad.')
    expect(wrapper.text()).toMatch(/Hoofdregistrator\s*Jan Peeters\s*Registrator 2\s*An Claes/)
  })

  it('only makes a real web link of a source clickable', async () => {
    backend(exactFire)
    const wrapper = await mountPage()

    const links = wrapper.findAll('.fire-page_sources a')

    expect(links).toHaveLength(1)
    expect(links[0]?.attributes('href')).toBe('https://www.example.be/artikel')
    expect(wrapper.text()).toContain('Verdacht')
  })

  it('shows the 404 page when the fire does not exist', async () => {
    backend(null, 404)
    const wrapper = await mountPage('/branden/999')

    expect(wrapper.find('h1').text()).toBe('Pagina niet gevonden')
  })

  it('shows an error when the backend fails', async () => {
    backend(null, 500)
    const wrapper = await mountPage()

    expect(wrapper.find('[role="alert"]').text()).toContain('Er ging iets mis')
  })

  it('compares the area with the other fires and counts the fires per month', async () => {
    backend(exactFire)
    const wrapper = await mountPage()

    expect(wrapper.text()).toContain('Groter dan 50% van de 2 andere branden')
    expect(wrapper.text()).toContain('In april 2025 waren er 2 branden in Antwerpen')
  })
})
