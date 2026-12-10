import { describe, it, expect } from 'vitest'
import {
  buildGraph,
  distanceToSegment,
  jsonLdToTriples,
  shortName,
  tripleText,
  type JsonLdNode,
} from '../graph'

const BRAND = 'https://wildfire.example/brand/WF000001'

// Zoals Comunica de CONSTRUCT als JSON-LD geeft, met de brand twee keer (elk UNION-blok geeft ze opnieuw).
const jsonLd: JsonLdNode[] = [
  {
    '@id': BRAND,
    '@type': ['https://wildfire.example/def#Wildfire'],
    'https://schema.org/name': [{ '@value': 'Heidebrand Brecht', '@language': 'nl' }],
    'https://schema.org/location': [{ '@id': 'https://wildfire.example/gemeente/brecht' }],
    'https://wildfire.example/def#cause': [{ '@id': 'https://wildfire.example/oorzaak/sigaret' }],
  },
  {
    '@id': BRAND,
    'https://schema.org/location': [{ '@id': 'https://wildfire.example/gemeente/brecht' }],
  },
  {
    '@id': 'https://wildfire.example/gemeente/brecht',
    'https://schema.org/name': [{ '@value': 'Brecht', '@language': 'nl' }],
    'https://schema.org/containedInPlace': [
      { '@id': 'https://wildfire.example/provincie/antwerpen' },
    ],
    'http://www.w3.org/2002/07/owl#sameAs': [{ '@id': 'http://www.wikidata.org/entity/Q724131' }],
  },
  {
    '@id': 'https://wildfire.example/provincie/antwerpen',
    'https://schema.org/name': [{ '@value': 'Antwerpen', '@language': 'nl' }],
  },
  {
    '@id': 'https://wildfire.example/oorzaak/sigaret',
    'http://www.w3.org/2004/02/skos/core#prefLabel': [{ '@value': 'Sigaret', '@language': 'nl' }],
  },
]

describe('shortName', () => {
  it('writes a URI with its prefix, like in Turtle', () => {
    expect(shortName('https://wildfire.example/gemeente/genk')).toBe('gem:genk')
    expect(shortName('http://www.wikidata.org/entity/Q189692')).toBe('wd:Q189692')
    expect(shortName('http://www.w3.org/1999/02/22-rdf-syntax-ns#type')).toBe('a')
    expect(shortName('https://other.example/x')).toBe('<https://other.example/x>')
  })
})

describe('jsonLdToTriples', () => {
  it('turns JSON-LD back into triples, each one only once', () => {
    const triples = jsonLdToTriples(jsonLd)
    const locations = triples.filter((t) => t.predicate === 'https://schema.org/location')

    expect(locations).toHaveLength(1)
    expect(triples.map(tripleText)).toContain('brand:WF000001 a wf:Wildfire .')
    expect(triples.map(tripleText)).toContain('brand:WF000001 schema:name "Heidebrand Brecht" .')
    expect(triples.map(tripleText)).toContain('gem:brecht owl:sameAs wd:Q724131 .')
  })
})

describe('buildGraph', () => {
  const graph = buildGraph(jsonLdToTriples(jsonLd), BRAND)
  const node = (id: string) => graph.nodes.find((n) => n.id === id)

  it('makes a line of every triple with a URI as object, and a label of every text', () => {
    expect(graph.edges.map((edge) => tripleText(edge.triple))).toEqual(
      expect.arrayContaining([
        'brand:WF000001 schema:location gem:brecht .',
        'gem:brecht schema:containedInPlace provincie:antwerpen .',
        'brand:WF000001 wf:cause oorzaak:sigaret .',
      ]),
    )
    expect(graph.edges).toHaveLength(5)
    expect(graph.labels.every((triple) => triple.literal)).toBe(true)
  })

  it('names a node after its schema:name or skos:prefLabel', () => {
    expect(node('https://wildfire.example/gemeente/brecht')?.label).toBe('Brecht')
    expect(node('https://wildfire.example/oorzaak/sigaret')?.label).toBe('Sigaret')
    expect(node('http://www.wikidata.org/entity/Q724131')?.label).toBe('wd:Q724131')
  })

  it('knows what kind of thing every node is', () => {
    expect(node(BRAND)?.kind).toBe('brand')
    expect(node('https://wildfire.example/provincie/antwerpen')?.kind).toBe('plaats')
    expect(node('https://wildfire.example/oorzaak/sigaret')?.kind).toBe('oorzaak')
    expect(node('http://www.wikidata.org/entity/Q724131')?.kind).toBe('wikidata')
    expect(node('https://wildfire.example/def#Wildfire')?.kind).toBe('klasse')
  })

  it('places every node between -1 and 1', () => {
    for (const { x, y } of graph.nodes) {
      expect(Math.abs(x)).toBeLessThanOrEqual(1)
      expect(Math.abs(y)).toBeLessThanOrEqual(1)
    }
  })
})

describe('distanceToSegment', () => {
  it('measures to the nearest point of the line', () => {
    expect(distanceToSegment(5, 3, 0, 0, 10, 0)).toBe(3)
    expect(distanceToSegment(-4, 3, 0, 0, 10, 0)).toBe(5)
  })
})
