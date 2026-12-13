import { flushPromises, mount } from '@vue/test-utils'
import { describe, it, expect, vi } from 'vitest'
import FireGraph from '../FireGraph.vue'

// p5 tekent op een canvas, en dat kan jsdom niet. Daarom een lege p5 die enkel bijhoudt wat er gebeurt.
const redraw = vi.fn<() => void>()
vi.mock('p5', () => ({
  default: class {
    width = 600
    constructor(sketch: (p: object) => void) {
      sketch(this)
    }
    redraw = redraw
    remove() {}
    resizeCanvas() {}
  },
}))

const response = {
  query: 'CONSTRUCT { ?brand schema:location ?gemeente } WHERE { ... }',
  graph: [
    {
      '@id': 'https://wildfire.example/brand/WF000001',
      'https://schema.org/name': [{ '@value': 'Heidebrand Brecht' }],
      'https://schema.org/location': [{ '@id': 'https://wildfire.example/gemeente/brecht' }],
      'https://wildfire.example/def#cause': [{ '@id': 'https://wildfire.example/oorzaak/sigaret' }],
    },
    {
      '@id': 'https://wildfire.example/gemeente/brecht',
      'https://schema.org/name': [{ '@value': 'Brecht' }],
    },
  ],
}

async function mountGraph(answer: Response = Response.json(response)) {
  const fetch = vi.fn<typeof globalThis.fetch>().mockResolvedValue(answer)
  vi.stubGlobal('fetch', fetch)

  const wrapper = mount(FireGraph, { props: { fireId: 1, caseCode: 'WF000001' } })
  await flushPromises()

  return { wrapper, fetch }
}

describe('FireGraph', () => {
  it('asks the graph of this fire', async () => {
    const { fetch } = await mountGraph()

    expect(String(fetch.mock.calls[0]?.[0])).toBe('/api/v1/fire-cases/1/graph')
  })

  it('describes the drawing for a screen reader', async () => {
    const { wrapper } = await mountGraph()

    expect(wrapper.find('[role="img"]').attributes('aria-label')).toBe(
      'Graaf van brand WF000001 met 3 bolletjes en 2 lijnen. De triples staan in de lijst eronder.',
    )
  })

  it('lists the triple behind every line', async () => {
    const { wrapper } = await mountGraph()

    expect(wrapper.findAll('.fire-graph_pick').map((button) => button.text())).toEqual([
      'brand:WF000001 schema:location gem:brecht .',
      'brand:WF000001 wf:cause oorzaak:sigaret .',
    ])
  })

  it('shows and highlights a triple chosen in the list', async () => {
    const { wrapper } = await mountGraph()
    const button = wrapper.findAll('.fire-graph_pick')[0]

    redraw.mockClear()
    await button?.trigger('click')

    expect(button?.attributes('aria-pressed')).toBe('true')
    expect(wrapper.find('.fire-graph_triple code').text()).toBe(
      'brand:WF000001 schema:location gem:brecht .',
    )
    expect(redraw).toHaveBeenCalled()
  })

  it('shows the CONSTRUCT query', async () => {
    const { wrapper } = await mountGraph()

    expect(wrapper.text()).toContain('CONSTRUCT { ?brand schema:location ?gemeente }')
  })

  it('says so when the graph cannot be loaded', async () => {
    const { wrapper } = await mountGraph(new Response(null, { status: 503 }))

    expect(wrapper.find('.fire-graph_note').text()).toBe('De graaf kon niet geladen worden.')
  })
})
