import { flushPromises, mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import CustomFeedForm from '../CustomFeedForm.vue'
import { fakeApi, LOOKUPS } from '@/test-utils/fakeApi'

const ORIGIN = window.location.origin

async function mountForm(status = 200) {
  fakeApi(LOOKUPS, status)

  const wrapper = mount(CustomFeedForm, { attachTo: document.body })
  await flushPromises()

  return wrapper
}

type Form = Awaited<ReturnType<typeof mountForm>>

// De knop van een keuzelijst, gevonden via haar label. Zo testen we meteen dat het label eraan hangt.
function select(wrapper: Form, label: string) {
  const id = wrapper
    .findAll('label')
    .find((candidate) => candidate.text() === label)
    ?.attributes('for')

  return wrapper.find(`[id="${id}"]`)
}

async function options(wrapper: Form, label: string): Promise<HTMLElement[]> {
  await select(wrapper, label).trigger('keydown', { key: 'Enter' })
  await flushPromises()

  return [...document.body.querySelectorAll<HTMLElement>('[role="option"]')]
}

async function choose(wrapper: Form, label: string, option: string): Promise<void> {
  const choice = (await options(wrapper, label)).find((item) => item.textContent?.trim() === option)

  choice?.dispatchEvent(new Event('pointerup', { bubbles: true }))
  await flushPromises()
}

describe('CustomFeedForm', () => {
  it('starts with the feed of all fires', async () => {
    const wrapper = await mountForm()

    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml`)
    expect(wrapper.find('a[type="application/rss+xml"]').attributes('href')).toBe(
      '/feeds/eigen.xml',
    )
  })

  it('gives every field a label', async () => {
    const wrapper = await mountForm()

    for (const label of ['Provincie', 'Gemeente', 'Vegetatie', 'Oorzaak']) {
      expect(select(wrapper, label).attributes('role')).toBe('combobox')
    }

    const area = wrapper.find('input')
    expect(wrapper.find(`label[for="${area.attributes('id')}"]`).text()).toBe(
      'Minstens zo groot (in hectare)',
    )
    expect(wrapper.find(`label[for="${wrapper.find('output').attributes('id')}"]`).text()).toBe(
      'Het adres van je feed',
    )
  })

  it('builds the address while you choose', async () => {
    const wrapper = await mountForm()

    await choose(wrapper, 'Provincie', 'Limburg')
    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml?province=limburg`)

    await choose(wrapper, 'Vegetatie', 'Heide')
    await choose(wrapper, 'Oorzaak', 'Menselijk / Sigaret')
    await wrapper.find('input').setValue('2,5')

    expect(wrapper.find('output').text()).toBe(
      `${ORIGIN}/feeds/eigen.xml?province=limburg&cause=sigaret&vegetation=heide&min_area=2.5`,
    )
    expect(wrapper.find('a[type="application/rss+xml"]').attributes('href')).toBe(
      '/feeds/eigen.xml?province=limburg&cause=sigaret&vegetation=heide&min_area=2.5',
    )
  })

  it('shows only the municipalities of the chosen province', async () => {
    const wrapper = await mountForm()

    await choose(wrapper, 'Provincie', 'Limburg')

    const names = (await options(wrapper, 'Gemeente')).map((item) => item.textContent?.trim())
    expect(names).toEqual(['Alle gemeenten', 'Genk'])
  })

  it('uses the municipality alone, and drops it when the province no longer fits', async () => {
    const wrapper = await mountForm()

    await choose(wrapper, 'Provincie', 'Limburg')
    await choose(wrapper, 'Gemeente', 'Genk')
    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml?municipality=genk`)

    await choose(wrapper, 'Provincie', 'Antwerpen')
    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml?province=antwerpen`)
  })

  it('offers Brussels between the provinces, as a region', async () => {
    const wrapper = await mountForm()

    await choose(wrapper, 'Provincie', 'Brussel')
    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml?region=brussels`)

    const names = (await options(wrapper, 'Gemeente')).map((item) => item.textContent?.trim())
    expect(names).toEqual(['Alle gemeenten', 'Watermaal-Bosvoorde'])
  })

  it('says so when the area is not a number, and leaves it out of the address', async () => {
    const wrapper = await mountForm()
    const area = wrapper.find('input')

    await area.setValue('veel')

    const error = wrapper.find(`[id="${area.attributes('aria-describedby')}"]`)
    expect(area.attributes('aria-invalid')).toBe('true')
    expect(error.text()).toBe('Geef een getal van 0 tot 100000.')
    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml`)
  })

  it('copies the address and says so', async () => {
    const writeText = vi.fn<Clipboard['writeText']>().mockResolvedValue(undefined)
    vi.stubGlobal('navigator', { clipboard: { writeText } })
    const wrapper = await mountForm()

    await choose(wrapper, 'Provincie', 'Limburg')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(writeText).toHaveBeenCalledWith(`${ORIGIN}/feeds/eigen.xml?province=limburg`)
    expect(wrapper.find('[role="status"]').text()).toBe('Het adres is gekopieerd.')
  })

  it('says so when copying fails', async () => {
    vi.stubGlobal('navigator', {
      clipboard: { writeText: vi.fn<Clipboard['writeText']>().mockRejectedValue(new Error()) },
    })
    const wrapper = await mountForm()

    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(wrapper.find('[role="status"]').text()).toContain('Kopiëren lukte niet')
  })

  it('says so when the lists cannot be loaded, and still gives an address', async () => {
    const wrapper = await mountForm(503)

    expect(wrapper.find('[role="alert"]').text()).toContain('keuzelijsten')
    expect(wrapper.find('output').text()).toBe(`${ORIGIN}/feeds/eigen.xml`)
  })
})
