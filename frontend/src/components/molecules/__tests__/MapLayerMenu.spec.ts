import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import MapLayerMenu from '../MapLayerMenu.vue'

async function mountOpen(baseLayer = 'canvas') {
  const wrapper = mount(MapLayerMenu, {
    props: { baseLayer, overlays: { placeNames: true, relief: false, heatmap: false } } as never,
    attachTo: document.body,
  })

  await wrapper.find('button').trigger('click')
  await flushPromises()

  return wrapper
}

const panel = () => document.body.querySelector<HTMLElement>('.layers_panel')

describe('MapLayerMenu', () => {
  it('opens a panel named after the button', async () => {
    const wrapper = await mountOpen()

    expect(wrapper.find('button').attributes('aria-expanded')).toBe('true')
    expect(panel()?.getAttribute('aria-label')).toBe('Kaartlagen')
  })

  it('chooses a base layer with the dot or with the name', async () => {
    const wrapper = await mountOpen()

    panel()?.querySelector<HTMLElement>('[role="radio"][value="satellite"]')?.click()
    panel()?.querySelector<HTMLElement>('label[for$="-osm"]')?.click()
    await flushPromises()

    expect(wrapper.emitted('update:baseLayer')).toEqual([['satellite'], ['osm']])
  })

  it('puts an extra layer on the map without touching the others', async () => {
    const wrapper = await mountOpen()

    panel()?.querySelectorAll<HTMLElement>('[role="checkbox"]')[1]?.click()
    await flushPromises()

    expect(wrapper.emitted('update:overlays')?.[0]).toEqual([
      { placeNames: true, relief: true, heatmap: false },
    ])
  })

  it('turns the heatmap of the fire cases on and off', async () => {
    const wrapper = await mountOpen()
    const heatmap = [...(panel()?.querySelectorAll('label') ?? [])].find((label) =>
      label.textContent?.includes('Heatmap visualisatie'),
    )

    heatmap?.click()
    await flushPromises()

    expect(wrapper.emitted('update:overlays')?.[0]).toEqual([
      { placeNames: true, relief: false, heatmap: true },
    ])
  })

  it('offers the place names only on the satellite images', async () => {
    const placeNames = () => panel()?.querySelector('[role="checkbox"]')

    const canvas = await mountOpen('canvas')
    expect(placeNames()?.hasAttribute('disabled')).toBe(true)
    canvas.unmount()

    await mountOpen('satellite')
    expect(placeNames()?.hasAttribute('disabled')).toBe(false)
  })
})
