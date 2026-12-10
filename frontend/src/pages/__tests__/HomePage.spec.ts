import { afterEach, describe, it, expect, vi } from 'vitest'
import { enableAutoUnmount, flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import HomePage from '../HomePage.vue'
import TheMap from '@/components/organisms/TheMap.vue'
import { withToasts } from '@/test-utils/withToasts'
import { useFireFiltersStore } from '@/stores/fireFilters'

const aarschot = {
  type: 'Feature',
  id: 19,
  geometry: { type: 'Point', coordinates: [4.47, 50.5] },
  properties: {
    case_code: 'DEMO0019',
    detected_at: '2026-05-11T10:00:00.000000Z',
    status: 'registered',
    municipality: 'Aarschot',
    area_ha: '47.53',
    has_perimeter: true,
    radius_m: 3000,
  },
}

function withFires(): void {
  vi.stubGlobal(
    'fetch',
    vi.fn<typeof fetch>((input) =>
      Promise.resolve(
        String(input).includes('/geojson')
          ? Response.json({ type: 'FeatureCollection', features: [aarschot] })
          : new Response(null, { status: 404 }),
      ),
    ),
  )
}

function screen(width: 'small' | 'medium' | 'large'): void {
  const minimum = { small: 0, medium: 48, large: 64 }[width]

  vi.spyOn(window, 'matchMedia').mockImplementation(
    (query) =>
      ({
        matches: Number(/min-width: (\d+)rem/.exec(query)?.[1] ?? Infinity) <= minimum,
        addEventListener() {},
        removeEventListener() {},
      }) as unknown as MediaQueryList,
  )
}

async function selectFire(wrapper: ReturnType<typeof mountPage>): Promise<void> {
  await flushPromises()
  wrapper.findComponent(TheMap).vm.$emit('select', 19)
  await flushPromises()
}

enableAutoUnmount(afterEach)

function mountPage(attach = false) {
  return mount(withToasts(HomePage), {
    global: { stubs: { RouterLink: RouterLinkStub } },
    attachTo: attach ? document.body : undefined,
  })
}

const mapView = () => document.getElementById('map-view')

async function click(selector: string, detail: number): Promise<void> {
  document
    .querySelector(selector)
    ?.dispatchEvent(new MouseEvent('click', { bubbles: true, detail }))
  await flushPromises()
}

describe('HomePage', () => {
  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('starts with a closed panel on a small screen', () => {
    const wrapper = mountPage()

    expect(wrapper.find('.filter-panel').classes()).toContain('filter-panel--closed')
    expect(wrapper.find('.map-page_open').exists()).toBe(true)
  })

  it('opens the panel and shows how many filters are active', async () => {
    useFireFiltersStore().filters.regions = ['flanders']
    const wrapper = mountPage()

    expect(wrapper.find('.map-page_count').text()).toContain('1')

    await wrapper.find('.map-page_open').trigger('click')

    expect(wrapper.find('.filter-panel').classes()).not.toContain('filter-panel--closed')
    expect(wrapper.find('.map-page_open').exists()).toBe(false)
  })

  it('skips to the map and keeps it out of reach behind the panel', async () => {
    const wrapper = mountPage()
    const inert = () => wrapper.find('.map-page_map').attributes('inert')

    expect(wrapper.find('.skip-link').attributes('href')).toBe('#map-view')
    expect(inert()).toBeUndefined()

    await wrapper.find('.map-page_open').trigger('click')
    expect(inert()).toBeDefined()

    await wrapper.find('.skip-link').trigger('click')
    await flushPromises()
    expect(inert()).toBeUndefined()
  })

  it('closes the panel with Escape on a small screen', async () => {
    const wrapper = mountPage()

    await wrapper.find('.map-page_open').trigger('click')
    await wrapper.find('.filter-panel').trigger('keydown', { key: 'Escape' })

    expect(wrapper.find('.filter-panel').classes()).toContain('filter-panel--closed')
  })

  it('starts with an open panel on a wide screen', () => {
    vi.spyOn(window, 'matchMedia').mockReturnValueOnce({
      matches: true,
      addEventListener() {},
      removeEventListener() {},
    } as unknown as MediaQueryList)

    expect(mountPage().find('.filter-panel').classes()).not.toContain('filter-panel--closed')
  })

  it('opens the detail panel of a fire when its flame is clicked', async () => {
    withFires()
    const wrapper = mountPage()

    expect(wrapper.find('.fire-panel').exists()).toBe(false)

    await selectFire(wrapper)

    expect(wrapper.find('.fire-panel h2').text()).toContain('DEMO0019')
    expect(wrapper.findComponent(TheMap).props('selected')).toBe(19)
    expect(wrapper.find('.map-page_map').attributes('inert')).toBeDefined()
  })

  it('closes the detail panel and forgets the fire', async () => {
    withFires()
    const wrapper = mountPage()
    await selectFire(wrapper)

    await wrapper.find('.fire-panel_close').trigger('click')
    await flushPromises()

    expect(wrapper.find('.fire-panel').exists()).toBe(false)
    expect(wrapper.findComponent(TheMap).props('selected')).toBeNull()
  })

  it('shows the map again on a small screen to zoom to the fire', async () => {
    withFires()
    const wrapper = mountPage()
    await selectFire(wrapper)

    const zoom = wrapper
      .findAll('.fire-panel button')
      .find((button) => button.text() === 'Zoom naar brand')
    await zoom?.trigger('click')
    await flushPromises()

    expect(wrapper.find('.fire-panel').exists()).toBe(false)
    expect(wrapper.findComponent(TheMap).props('selected')).toBe(19)
    expect(wrapper.find('.map-page_map').attributes('inert')).toBeUndefined()
  })

  it('keeps the detail panel open while zooming on a wide screen', async () => {
    screen('large')
    withFires()
    const wrapper = mountPage()
    await selectFire(wrapper)

    const zoom = wrapper
      .findAll('.fire-panel button')
      .find((button) => button.text() === 'Zoom naar brand')
    await zoom?.trigger('click')

    expect(wrapper.find('.fire-panel').exists()).toBe(true)
    expect(wrapper.find('.filter-panel').classes()).not.toContain('filter-panel--closed')
  })

  it('shows only one panel at a time on a medium screen', async () => {
    screen('medium')
    withFires()
    const wrapper = mountPage()
    await selectFire(wrapper)

    expect(wrapper.find('.filter-panel').classes()).toContain('filter-panel--closed')

    await wrapper.find('.map-page_open').trigger('click')
    await flushPromises()

    expect(wrapper.find('.fire-panel').exists()).toBe(false)
  })

  it('keeps the map focused when the filters are opened or closed with the mouse', async () => {
    screen('large')
    mountPage(true)

    await click('.filter-panel_close', 1)
    expect(document.activeElement).toBe(mapView())

    await click('.map-page_open', 1)
    expect(document.activeElement).toBe(mapView())
  })

  it('moves the focus into the filters when they are opened with the keyboard', async () => {
    screen('large')
    mountPage(true)

    await click('.filter-panel_close', 1)
    await click('.map-page_open', 0)

    expect(document.activeElement?.closest('.filter-panel')).not.toBeNull()
  })

  it('moves the focus into the filters on a small screen, the map is behind them', async () => {
    mountPage(true)

    await click('.map-page_open', 1)

    expect(document.activeElement?.closest('.filter-panel')).not.toBeNull()
  })

  it('gives the focus back to the map after zooming with the buttons', async () => {
    mountPage(true)

    await click('[aria-label="Inzoomen"]', 1)

    expect(document.activeElement).toBe(mapView())
  })

  it('keeps the map focused when a fire is clicked on a wide screen', async () => {
    screen('large')
    withFires()
    const wrapper = mountPage(true)
    mapView()?.focus()

    await selectFire(wrapper)

    expect(wrapper.find('.fire-panel').exists()).toBe(true)
    expect(document.activeElement).toBe(mapView())
  })

  it('moves the focus into the detail panel on a small screen, the map is behind it', async () => {
    withFires()
    const wrapper = mountPage(true)

    await selectFire(wrapper)

    expect(document.activeElement?.classList).toContain('fire-panel_title')
  })

  it('focuses the map after zooming to a fire', async () => {
    screen('large')
    withFires()
    const wrapper = mountPage(true)
    await selectFire(wrapper)

    const zoom = wrapper
      .findAll('.fire-panel button')
      .find((button) => button.text() === 'Zoom naar brand')
    await zoom?.trigger('click')
    await flushPromises()

    expect(document.activeElement).toBe(mapView())
  })
})
