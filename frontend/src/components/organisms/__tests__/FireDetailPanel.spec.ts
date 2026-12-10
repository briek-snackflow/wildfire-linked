import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import FireDetailPanel from '../FireDetailPanel.vue'
import type { FireListItem } from '@/types/fires'

const labels = (text: string) => ({
  label_nl: text,
  label_fr: text,
  label_de: text,
  label_en: text,
})

const fire: FireListItem = {
  id: 19,
  case_code: 'WF000019',
  detected_at: '2026-05-11T10:00:00.000000Z',
  status: 'registered',
  municipality: { name: 'Aarschot' },
  area_ha: 47.53,
}

const detail = {
  id: 19,
  case_code: 'WF000019',
  uri: 'https://wildfire.example/brand/WF000019',
  name: 'Bosbrand Aarschot',
  detected_at: '2026-05-11T10:00:00+02:00',
  ended_at: null,
  year: 2026,
  status: 'registered',
  area_ha: '47.53',
  location: { type: 'Point', coordinates: [4.83, 50.98] },
  municipality: {
    id: 'aarschot',
    name: 'Aarschot',
    region: 'flanders',
    province: { id: 'vlaams-brabant', name: 'Vlaams-Brabant' },
    wikidata: null,
  },
  cause: {
    id: 'bliksem',
    code: 'bliksem',
    ...labels('Bliksem'),
    parent: { id: 'natuurlijk', code: 'natuurlijk', ...labels('Natuurlijk') },
  },
  vegetation: { id: 'naaldbos', name: 'Naaldbos' },
  mentions: [],
}

const fetchMock = vi.fn<typeof fetch>()

function mountPanel(props: { fire: FireListItem | null } = { fire }) {
  return mount(FireDetailPanel, {
    props,
    attachTo: document.body,
    global: { stubs: { RouterLink: RouterLinkStub } },
  })
}

function facts(): string[][] {
  return [...document.querySelectorAll('.fire-panel_fact')].map((row) => [
    row.querySelector('dt')?.textContent ?? '',
    row.querySelector('dd')?.textContent ?? '',
  ])
}

describe('FireDetailPanel', () => {
  beforeEach(() => {
    fetchMock.mockReset()
    fetchMock.mockImplementation(() => Promise.resolve(Response.json({ data: detail })))
    vi.stubGlobal('fetch', fetchMock)
  })

  it('stays closed without a fire', () => {
    mountPanel({ fire: null })

    expect(document.querySelector('[role="dialog"]')).toBeNull()
    expect(fetchMock).not.toHaveBeenCalled()
  })

  it('shows what the map already knows and skeletons for the rest while loading', () => {
    mountPanel()

    const dialog = document.querySelector('[role="dialog"]')
    expect(dialog?.querySelector('h2')?.textContent).toContain('WF000019')
    expect(dialog?.querySelector('.status-badge')?.textContent).toContain('Einde onbekend')
    expect(facts()).toEqual([
      ['Gevonden op', '11 mei 2026'],
      ['Oppervlakte', '47,53 ha'],
      ['Gewest', ''],
      ['Vegetatie', ''],
      ['Geblust op', ''],
      ['Oorzaak', ''],
    ])
    expect(dialog?.querySelectorAll('dd .skeleton')).toHaveLength(4)
    expect(dialog?.querySelector('.fire-panel_place .skeleton')).not.toBeNull()
    expect(dialog?.querySelector('[role="status"]')?.textContent).toContain('Meer gegevens laden')
  })

  it('adds the details of the fire from the backend', async () => {
    mountPanel()
    await flushPromises()

    expect(String(fetchMock.mock.calls[0]?.[0])).toBe('/api/v1/fire-cases/19')
    expect(document.querySelector('.fire-panel_place')?.textContent).toBe(
      'Aarschot, Vlaams-Brabant',
    )
    expect(facts()).toEqual([
      ['Gevonden op', '11 mei 2026'],
      ['Oppervlakte', '47,53 ha'],
      ['Gewest', 'Vlaanderen'],
      ['Vegetatie', 'Naaldbos'],
      ['Geblust op', 'Onbekend'],
      ['Oorzaak', 'Bliksem (natuurlijk)'],
    ])
    expect(document.querySelector('[role="status"]')).toBeNull()
    expect(document.querySelector('.skeleton')).toBeNull()
  })

  it('says what is unknown instead of leaving it empty', async () => {
    fetchMock.mockImplementation(() =>
      Promise.resolve(
        Response.json({
          data: {
            ...detail,
            municipality: { ...detail.municipality, province: null },
            cause: null,
            vegetation: null,
          },
        }),
      ),
    )
    mountPanel({ fire: { ...fire, area_ha: null } })
    await flushPromises()

    expect(document.querySelector('.fire-panel_place')?.textContent).toBe('Aarschot')
    expect(facts().map(([, value]) => value)).toEqual([
      '11 mei 2026',
      'Onbekend',
      'Vlaanderen',
      'Onbekend',
      'Onbekend',
      'Onbekend',
    ])
  })

  it('shows the day the fire was put out', async () => {
    fetchMock.mockImplementation(() =>
      Promise.resolve(
        Response.json({ data: { ...detail, ended_at: '2026-05-12T08:00:00+02:00' } }),
      ),
    )
    mountPanel()
    await flushPromises()

    expect(facts()).toContainEqual(['Geblust op', '12 mei 2026'])
  })

  it('tells when the details could not be loaded', async () => {
    fetchMock.mockImplementation(() => Promise.resolve(new Response(null, { status: 500 })))
    mountPanel()
    await flushPromises()

    expect(document.querySelector('[role="alert"]')?.textContent).toContain('niet geladen')
    expect(facts()).toHaveLength(2)
    expect(document.querySelector('.skeleton')).toBeNull()
  })

  it('links to the detail page and asks the map to zoom to the fire', async () => {
    const wrapper = mountPanel()

    expect(wrapper.getComponent(RouterLinkStub).props('to')).toEqual({
      name: 'fire-detail',
      params: { code: 'WF000019' },
    })

    const zoom = [...document.querySelectorAll('button')].find((button) =>
      button.textContent?.includes('Zoom naar brand'),
    )
    zoom?.click()

    expect(wrapper.emitted('zoom')).toEqual([[19]])
  })

  it('closes with the close button', () => {
    const wrapper = mountPanel()

    document.querySelector<HTMLButtonElement>('[aria-label="Detailpaneel sluiten"]')?.click()

    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('closes with Escape', async () => {
    const wrapper = mountPanel()
    await flushPromises()

    document.activeElement?.dispatchEvent(
      new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
    )

    expect(wrapper.emitted('close')).toHaveLength(1)
  })

  it('leaves the focus where it was when it opens, so the map keeps it', async () => {
    const map = document.createElement('div')
    map.tabIndex = 0
    document.body.append(map)
    map.focus()

    mountPanel()
    await flushPromises()

    expect(document.activeElement).toBe(map)
  })

  it('can put the focus on the title', async () => {
    const wrapper = mountPanel()
    await flushPromises()

    wrapper.vm.focus()

    expect(document.activeElement?.classList).toContain('fire-panel_title')
  })
})
