import { flushPromises, mount } from '@vue/test-utils'
import { describe, it, expect, vi } from 'vitest'
import FireWikidata from '../FireWikidata.vue'

const response = {
  query: 'SELECT ?inwoners WHERE { SERVICE <https://query.wikidata.org/sparql> { } }',
  wikidata: {
    uri: 'http://www.wikidata.org/entity/Q819164',
    municipality: 'Hechtel-Eksel',
    population: 12290,
    area_km2: 76.7,
    mayor: 'Jan Dalemans',
    website: 'https://www.hechtel-eksel.be',
    image: 'http://commons.wikimedia.org/wiki/Special:FilePath/Kerk.jpg',
  },
}

async function mountCard(answer: Response = Response.json(response)) {
  const fetch = vi.fn<typeof globalThis.fetch>().mockResolvedValue(answer)
  vi.stubGlobal('fetch', fetch)

  const wrapper = mount(FireWikidata, { props: { fireId: 42, municipality: 'Hechtel-Eksel' } })
  await flushPromises()

  return { wrapper, fetch }
}

describe('FireWikidata', () => {
  it('asks Wikidata for this fire', async () => {
    const { fetch } = await mountCard()

    expect(String(fetch.mock.calls[0]?.[0])).toBe('/api/v1/fire-cases/42/wikidata')
  })

  it('says that it can take a while', () => {
    vi.stubGlobal(
      'fetch',
      vi.fn(() => new Promise(() => {})),
    )
    const wrapper = mount(FireWikidata, { props: { fireId: 42, municipality: 'Hechtel-Eksel' } })

    expect(wrapper.text()).toContain('De eerste keer kan dat tot een halve minuut duren.')
  })

  it('shows the facts, the photo with its source and the links', async () => {
    const { wrapper } = await mountCard()

    expect(wrapper.text()).toContain('Hechtel-Eksel volgens Wikidata')
    expect(wrapper.text()).toContain('12.290')
    expect(wrapper.text()).toContain('Jan Dalemans')
    expect(wrapper.find('img').attributes('src')).toBe(
      'https://commons.wikimedia.org/wiki/Special:FilePath/Kerk.jpg?width=640',
    )
    expect(wrapper.find('img').attributes('alt')).toBe('Kerk')
    expect(wrapper.findAll('a').map((link) => link.attributes('href'))).toEqual([
      'https://commons.wikimedia.org/wiki/File:Kerk.jpg',
      'https://www.hechtel-eksel.be',
      'http://www.wikidata.org/entity/Q819164',
    ])
  })

  it('shows the query with SERVICE', async () => {
    const { wrapper } = await mountCard()

    expect(wrapper.find('pre').text()).toContain('SERVICE <https://query.wikidata.org/sparql>')
  })

  it('leaves out the photo when there is none', async () => {
    const { wrapper } = await mountCard(
      Response.json({ ...response, wikidata: { ...response.wikidata, image: null } }),
    )

    expect(wrapper.find('img').exists()).toBe(false)
  })

  it('passes on the message of the backend when Wikidata does not answer', async () => {
    const { wrapper } = await mountCard(
      Response.json(
        { message: 'Wikidata antwoordt nu niet. Probeer later opnieuw.' },
        { status: 503 },
      ),
    )

    expect(wrapper.find('.fire-wikidata_note').text()).toBe(
      'Wikidata antwoordt nu niet. Probeer later opnieuw.',
    )
  })
})
