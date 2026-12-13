import { describe, it, expect, vi } from 'vitest'
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import MapFilterPanel from '../MapFilterPanel.vue'
import { useFireFiltersStore } from '@/stores/fireFilters'

function mountPanel() {
  return mount(MapFilterPanel, {
    props: { open: true },
    attachTo: document.body,
    global: { stubs: { RouterLink: RouterLinkStub } },
  })
}

type Panel = ReturnType<typeof mountPanel>

function control(wrapper: Panel, text: string) {
  const label = wrapper.findAll('label').find((item) => item.text() === text)

  return wrapper.find(`[id="${label?.attributes('for')}"]`)
}

async function openList(wrapper: Panel, text: string): Promise<HTMLElement[]> {
  const target = control(wrapper, text)
  const combobox = target.element.tagName === 'INPUT'

  await target.trigger('keydown', { key: combobox ? 'ArrowDown' : 'Enter' })
  await flushPromises()

  return [...document.body.querySelectorAll<HTMLElement>('[role="option"]')]
}

async function choose(wrapper: Panel, text: string, option: string): Promise<void> {
  const combobox = control(wrapper, text).element.tagName === 'INPUT'
  const choice = (await openList(wrapper, text)).find((item) => item.textContent?.trim() === option)

  if (combobox) choice?.click()
  else choice?.dispatchEvent(new Event('pointerup', { bubbles: true }))
  await flushPromises()
}

async function check(wrapper: Panel, text: string): Promise<void> {
  const label = wrapper.findAll('label').find((item) => item.text() === text)

  await wrapper.find(`#${label?.attributes('for')}`).trigger('click')
}

// De keuzelijsten zoals de backend ze geeft (GET /api/v1/lookups/*). Een id is het laatste stuk van de URI.
const lookups: Record<string, object[]> = {
  provinces: [
    { id: 'antwerpen', name: 'Antwerpen' },
    { id: 'limburg', name: 'Limburg' },
  ],
  municipalities: [
    { id: 'mol', name: 'Mol', region: 'flanders', province_id: 'antwerpen' },
    { id: 'lommel', name: 'Lommel', region: 'flanders', province_id: 'limburg' },
    {
      id: 'watermaal-bosvoorde',
      name: 'Watermaal-Bosvoorde',
      region: 'brussels',
      province_id: null,
    },
  ],
  causes: [
    { id: 'menselijk', label: 'Menselijk', parent_id: null },
    { id: 'onvoorzichtigheid', label: 'Onvoorzichtigheid', parent_id: 'menselijk' },
    { id: 'sigaret', label: 'Sigaret', parent_id: 'onvoorzichtigheid' },
    { id: 'bliksem', label: 'Bliksem', parent_id: 'natuurlijk' },
    { id: 'natuurlijk', label: 'Natuurlijk', parent_id: null },
  ],
  vegetations: [
    { id: 'bos', name: 'Bos' },
    { id: 'heide', name: 'Heide' },
  ],
}

async function mountPanelWithLookups() {
  vi.stubGlobal(
    'fetch',
    vi.fn<typeof fetch>().mockImplementation(async (input) => {
      // De kaart haalt ook als gast de branden op: geef een lege lijst terug.
      if (String(input).includes('/fire-cases/geojson')) {
        return Response.json({
          type: 'FeatureCollection',
          features: [],
          query: 'SELECT ?code WHERE { ?brand a wf:Wildfire }',
        })
      }

      const name = String(input).split('/lookups/')[1] ?? ''

      return Response.json({ data: lookups[name] ?? [] })
    }),
  )

  const wrapper = mountPanel()
  await flushPromises()

  return wrapper
}

async function optionTexts(wrapper: Panel, text: string): Promise<string[]> {
  const texts = (await openList(wrapper, text)).map((item) => item.textContent?.trim() ?? '')

  document.activeElement?.dispatchEvent(
    new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
  )
  await flushPromises()

  return texts
}

describe('MapFilterPanel', () => {
  it('asks to close with the collapse button', async () => {
    const wrapper = mountPanel()

    await wrapper.find('[aria-label="Filters inklappen"]').trigger('click')

    expect(wrapper.emitted('close')).toHaveLength(1)
    expect(wrapper.emitted('close')?.[0]?.[0]).toBeInstanceOf(MouseEvent)
  })

  it('chooses the period in one button with a calendar', () => {
    const wrapper = mountPanel()

    expect(wrapper.find('button[aria-haspopup="dialog"]').text()).toContain('Alle periodes')
    expect(wrapper.find('input[type="date"]').exists()).toBe(false)
  })

  it('keeps the filters in the shared state', async () => {
    const wrapper = mountPanel()

    await check(wrapper, 'Wallonië')

    expect(useFireFiltersStore().filters.regions).toEqual(['wallonia'])
  })

  it('has no search field, and the sorting only in the list of fires', async () => {
    const wrapper = mountPanel()

    expect(wrapper.find('input[type="search"]').exists()).toBe(false)
    expect(wrapper.find('.filter-panel_body').text()).not.toContain('Sorteren')

    await wrapper.find('.fire-list_toggle').trigger('click')
    await choose(wrapper, 'Sorteren op', 'Grootste oppervlakte')

    expect(useFireFiltersStore().filters.sort).toBe('-area_ha')
  })

  it('tells a screen reader how many filters are active', async () => {
    const wrapper = mountPanel()
    const status = wrapper.find('[role="status"]')

    expect(status.text()).toBe('Geen filters actief')

    await check(wrapper, 'Wallonië')
    expect(status.text()).toBe('1 filter actief')

    await check(wrapper, 'Vlaanderen')
    const minimum = control(wrapper, 'Minimum (ha)')
    await minimum.setValue('10')
    await minimum.trigger('keydown', { key: 'Enter' })
    expect(useFireFiltersStore().filters.minArea).toBe('10')
    expect(status.text()).toBe('2 filters actief')
  })

  it('shows only filters for what is in the linked data', () => {
    const text = mountPanel().text()

    for (const title of ['Periode', 'Locatie', 'Oorzaak', 'Vegetatie', 'Oppervlakte']) {
      expect(text).toContain(title)
    }
    for (const title of ['Status', 'Hulpverleningszone', 'Ecosysteem', 'historische']) {
      expect(text).not.toContain(title)
    }
  })

  it('fills the dropdowns from the API', async () => {
    const wrapper = await mountPanelWithLookups()

    expect(await optionTexts(wrapper, 'Provincie')).toEqual([
      'Alle provincies',
      'Antwerpen',
      'Limburg',
    ])
    expect(await optionTexts(wrapper, 'Gemeente')).toEqual([
      'Alle gemeenten',
      'Mol',
      'Lommel',
      'Watermaal-Bosvoorde',
    ])
  })

  it('shows every cause with the causes above it', async () => {
    const wrapper = await mountPanelWithLookups()

    expect(await optionTexts(wrapper, 'Oorzaak')).toEqual([
      'Alle oorzaken',
      'Menselijk',
      'Menselijk / Onvoorzichtigheid',
      'Menselijk / Onvoorzichtigheid / Sigaret',
      'Natuurlijk',
      'Natuurlijk / Bliksem',
    ])
  })

  it('keeps the chosen id of a dropdown in the shared state', async () => {
    const wrapper = await mountPanelWithLookups()

    await choose(wrapper, 'Provincie', 'Limburg')
    await choose(wrapper, 'Oorzaak', 'Menselijk / Onvoorzichtigheid / Sigaret')

    const { filters } = useFireFiltersStore()
    expect(filters.province).toBe('limburg')
    expect(filters.cause).toBe('sigaret')
  })

  it('filters on the vegetation from vegetation.ttl', async () => {
    const wrapper = await mountPanelWithLookups()

    expect(await optionTexts(wrapper, 'Vegetatie')).toEqual(['Alle vegetatie', 'Bos', 'Heide'])

    await choose(wrapper, 'Vegetatie', 'Heide')

    expect(useFireFiltersStore().filters.vegetation).toBe('heide')
  })

  it('narrows the municipalities to the chosen province', async () => {
    const wrapper = await mountPanelWithLookups()

    await choose(wrapper, 'Provincie', 'Limburg')

    expect(await optionTexts(wrapper, 'Gemeente')).toEqual(['Alle gemeenten', 'Lommel'])
  })

  it('shows the SPARQL query behind the map', async () => {
    const wrapper = await mountPanelWithLookups()
    const sparql = wrapper.find('.filter-panel_sparql')

    expect(sparql.find('summary').text()).toBe('Toon SPARQL')
    expect(sparql.find('code').text()).toContain('?brand a wf:Wildfire')
  })

  it('drops a chosen municipality that is outside the new province', async () => {
    const wrapper = await mountPanelWithLookups()
    const { filters } = useFireFiltersStore()

    await choose(wrapper, 'Gemeente', 'Mol')
    expect(filters.municipality).toBe('mol')
    await choose(wrapper, 'Provincie', 'Limburg')
    await flushPromises()

    expect(filters.municipality).toBe('')
  })

  it('hides the restricted filters from a visitor', () => {
    expect(mountPanel().text()).not.toContain('Afgeschermde gegevens')
  })

  it('clears the filters with one button', async () => {
    const wrapper = mountPanel()
    const clear = () => wrapper.find('.filter-panel_title button')

    expect(clear().attributes('disabled')).toBeDefined()

    await check(wrapper, 'Wallonië')
    await clear().trigger('click')

    expect(useFireFiltersStore().activeCount).toBe(0)
  })

  it('links only to the RSS feeds, not to privacy or cookie pages', () => {
    const links = mountPanel().findAllComponents(RouterLinkStub)

    expect(links.map((link) => link.props('to'))).toEqual(['/feeds'])
    expect(mountPanel().find('a[href]').exists()).toBe(false)
  })
})
