import { describe, it, expect, vi } from 'vitest'
import { flushPromises } from '@vue/test-utils'
import { useFireCasesStore } from '../fireCases'
import { useFireFiltersStore } from '../fireFilters'

const collection = {
  type: 'FeatureCollection',
  features: [
    {
      type: 'Feature',
      id: 1,
      geometry: { type: 'Point', coordinates: [4.35, 50.85] },
      properties: {
        case_code: 'BE260001',
        detected_at: '2026-07-14T12:30:00+00:00',
        status: 'found',
        municipality: 'Brussel',
        area_ha: null,
        has_perimeter: false,
      },
    },
    {
      type: 'Feature',
      id: 2,
      geometry: { type: 'Point', coordinates: [5.3, 51.1] },
      properties: {
        case_code: 'BE260002',
        detected_at: '2026-08-01T10:00:00+00:00',
        status: 'complete',
        municipality: 'Lommel',
        area_ha: '12.5000',
        has_perimeter: true,
      },
    },
  ],
}

// De branden-requests, met of zonder filters in de query.
function isFireRequest(url: unknown): boolean {
  return String(url).split('?')[0]!.endsWith('/fire-cases/geojson')
}

function respond(status: number, body: object): Response {
  return {
    ok: status >= 200 && status < 300,
    status,
    json: () => Promise.resolve(body),
  } as Response
}

// Beantwoordt de vraag naar de branden zoals de backend.
function fakeBackend(fireStatus = 200) {
  return vi
    .fn<typeof fetch>()
    .mockImplementation(async (input) =>
      isFireRequest(input) ? respond(fireStatus, collection) : respond(404, {}),
    )
}

function fireCalls(fetchMock: ReturnType<typeof fakeBackend>) {
  return fetchMock.mock.calls.filter(([url]) => isFireRequest(url))
}

function lastFireCall(fetchMock: ReturnType<typeof fakeBackend>) {
  const calls = fireCalls(fetchMock)
  return calls[calls.length - 1]
}

describe('useFireCasesStore', () => {
  it('sends the filters along and fetches again when one changes', async () => {
    const fetchMock = fakeBackend()
    vi.stubGlobal('fetch', fetchMock)
    useFireCasesStore()
    const { filters } = useFireFiltersStore()

    await flushPromises()

    // Standaard zonder filters: alle branden.
    const before = fireCalls(fetchMock).length
    expect(String(lastFireCall(fetchMock)?.[0])).toMatch(/\/fire-cases\/geojson$/)

    filters.regions = ['wallonia']
    await flushPromises()

    expect(fireCalls(fetchMock)).toHaveLength(before + 1)
    expect(String(lastFireCall(fetchMock)?.[0])).toContain(
      '/fire-cases/geojson?region%5B%5D=wallonia',
    )
  })

  it('keeps showing the previous fires while the filtered ones load', async () => {
    vi.stubGlobal('fetch', fakeBackend())
    const fires = useFireCasesStore()
    const { filters } = useFireFiltersStore()

    await flushPromises()

    filters.cause = 'menselijk'
    await Promise.resolve()

    expect(fires.fireCases).toEqual(collection)
  })

  it('gives the fires for the list in the chosen order', async () => {
    vi.stubGlobal('fetch', fakeBackend())
    const fires = useFireCasesStore()
    const { filters } = useFireFiltersStore()

    await flushPromises()

    expect(fires.fires.map((fire) => fire.case_code)).toEqual(['BE260002', 'BE260001'])
    expect(fires.fires[0]).toEqual({
      id: 2,
      case_code: 'BE260002',
      detected_at: '2026-08-01T10:00:00+00:00',
      status: 'complete',
      municipality: { name: 'Lommel' },
      area_ha: 12.5,
    })

    filters.sort = 'municipality'

    expect(fires.fires.map((fire) => fire.municipality.name)).toEqual(['Brussel', 'Lommel'])
    // De sortering haalt niets opnieuw op.
    filters.sort = 'area_ha'
    expect(fires.fires.map((fire) => fire.area_ha)).toEqual([12.5, null])
  })

  it('reports an error when the fire cases cannot be loaded', async () => {
    vi.stubGlobal('fetch', fakeBackend(500))
    const fires = useFireCasesStore()

    await flushPromises()

    expect(fires.hasError).toBe(true)
    expect(fires.fireCases).toBeNull()
  })
})
