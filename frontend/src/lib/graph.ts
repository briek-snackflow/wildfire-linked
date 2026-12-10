import { api } from '@/lib/api'

// De graaf rond één brand (GET /api/v1/fire-cases/{id}/graph). De backend vraagt hem met een
// CONSTRUCT-query aan Comunica en geeft hem door als JSON-LD. Hier maken we er eerst weer triples van,
// en daarna bolletjes (knopen) en lijnen voor de tekening met p5.

// Eén waarde in JSON-LD: een verwijzing ({ '@id' }) of tekst ({ '@value', '@language' }).
interface JsonLdValue {
  '@id'?: string
  '@value'?: string
  '@language'?: string
}

export type JsonLdNode = { '@id': string; '@type'?: string[] } & Record<
  string,
  string | string[] | JsonLdValue[] | undefined
>

export interface GraphResponse {
  graph: JsonLdNode[]
  query: string
}

export interface Triple {
  subject: string
  predicate: string
  object: string
  // true: object is tekst (bv. "Genk"), false: object is een URI.
  literal: boolean
}

export type NodeKind = 'brand' | 'plaats' | 'oorzaak' | 'vegetatie' | 'wikidata' | 'klasse'

export interface GraphNode {
  id: string
  label: string
  kind: NodeKind
  // Plaats in de tekening, tussen -1 en 1. De brand staat in het midden (0, 0).
  x: number
  y: number
}

export interface GraphEdge {
  // De triple achter deze lijn.
  triple: Triple
  from: GraphNode
  to: GraphNode
}

export interface Graph {
  nodes: GraphNode[]
  edges: GraphEdge[]
  // De triples met tekst (namen en labels). Die zijn geen lijn, maar de tekst bij een bolletje.
  labels: Triple[]
}

const RDF_TYPE = 'http://www.w3.org/1999/02/22-rdf-syntax-ns#type'

// Dezelfde prefixen als in de backend, om URI's kort te tonen: gem:genk in plaats van de hele URI.
const PREFIXES: [string, string][] = [
  ['brand', 'https://wildfire.example/brand/'],
  ['gem', 'https://wildfire.example/gemeente/'],
  ['provincie', 'https://wildfire.example/provincie/'],
  ['gewest', 'https://wildfire.example/gewest/'],
  ['oorzaak', 'https://wildfire.example/oorzaak/'],
  ['vegetatie', 'https://wildfire.example/vegetatie/'],
  ['wf', 'https://wildfire.example/def#'],
  ['schema', 'https://schema.org/'],
  ['skos', 'http://www.w3.org/2004/02/skos/core#'],
  ['owl', 'http://www.w3.org/2002/07/owl#'],
  ['wd', 'http://www.wikidata.org/entity/'],
]

export async function fetchFireGraph(id: number): Promise<GraphResponse> {
  const response = await api(`/fire-cases/${id}/graph`)

  if (!response.ok) {
    throw new Error('De graaf kon niet geladen worden.')
  }

  return response.json()
}

// https://wildfire.example/gemeente/genk wordt gem:genk, rdf:type wordt a (zoals in Turtle).
export function shortName(uri: string): string {
  if (uri === RDF_TYPE) return 'a'

  const match = PREFIXES.find(([, namespace]) => uri.startsWith(namespace))

  return match ? `${match[0]}:${uri.slice(match[1].length)}` : `<${uri}>`
}

// Een triple zoals in Turtle, bv. brand:WF000042 schema:location gem:genk .
export function tripleText({ subject, predicate, object, literal }: Triple): string {
  const value = literal ? `"${object}"` : shortName(object)

  return `${shortName(subject)} ${shortName(predicate)} ${value} .`
}

// JSON-LD terug naar triples. Comunica geeft dezelfde knoop soms meer dan eens (zie de query:
// elk UNION-blok geeft de brand opnieuw), daarom houden we elke triple maar één keer.
export function jsonLdToTriples(nodes: JsonLdNode[]): Triple[] {
  const triples = new Map<string, Triple>()

  function add(triple: Triple): void {
    triples.set(`${triple.subject} ${triple.predicate} ${triple.object} ${triple.literal}`, triple)
  }

  for (const node of nodes) {
    for (const type of node['@type'] ?? []) {
      add({ subject: node['@id'], predicate: RDF_TYPE, object: type, literal: false })
    }

    for (const [predicate, values] of Object.entries(node)) {
      if (predicate.startsWith('@') || !Array.isArray(values)) continue

      for (const value of values as JsonLdValue[]) {
        if (value['@id']) {
          add({ subject: node['@id'], predicate, object: value['@id'], literal: false })
        } else if (value['@value'] !== undefined) {
          add({ subject: node['@id'], predicate, object: value['@value'], literal: true })
        }
      }
    }
  }

  return [...triples.values()]
}

function kindOf(uri: string, isClass: boolean): NodeKind {
  if (isClass) return 'klasse'
  if (uri.startsWith('https://wildfire.example/brand/')) return 'brand'
  if (uri.startsWith('https://wildfire.example/oorzaak/')) return 'oorzaak'
  if (uri.startsWith('https://wildfire.example/vegetatie/')) return 'vegetatie'
  if (uri.startsWith('http://www.wikidata.org/')) return 'wikidata'

  return 'plaats'
}

/**
 * Van triples naar bolletjes en lijnen. Elke triple met een URI als object wordt een lijn.
 *
 * De schikking: de brand staat in het midden. Wat rechtstreeks aan de brand hangt (gemeente, oorzaak,
 * vegetatie, klasse) staat op een cirkel errond. Wat daar weer aan hangt (provincie, bredere oorzaak,
 * Wikidata) staat telkens een cirkel verder, in dezelfde richting als het bolletje ervoor.
 * Zo lees je een pad van binnen naar buiten: brand, gemeente, provincie, gewest.
 */
export function buildGraph(triples: Triple[], brand: string): Graph {
  const labels = triples.filter((triple) => triple.literal)
  const links = triples.filter((triple) => !triple.literal)
  const classes = new Set(links.filter((t) => t.predicate === RDF_TYPE).map((t) => t.object))

  // Het label van een bolletje: de naam (schema:name) of het label (skos:prefLabel).
  function label(uri: string): string {
    return labels.find((triple) => triple.subject === uri)?.object ?? shortName(uri)
  }

  // Breedte eerst vanaf de brand: welke knoop hangt aan welke, en hoe ver van het midden.
  const children = new Map<string, string[]>()
  const depth = new Map<string, number>([[brand, 0]])
  const queue = [brand]

  while (queue.length > 0) {
    const current = queue.shift() as string

    for (const triple of links.filter((t) => t.subject === current)) {
      if (depth.has(triple.object)) continue

      depth.set(triple.object, (depth.get(current) ?? 0) + 1)
      children.set(current, [...(children.get(current) ?? []), triple.object])
      queue.push(triple.object)
    }
  }

  const nodes = new Map<string, GraphNode>()
  const step = 1 / Math.max(1, ...depth.values())

  function place(uri: string, angle: number, spread: number): void {
    const level = depth.get(uri) ?? 0

    nodes.set(uri, {
      id: uri,
      label: label(uri),
      kind: kindOf(uri, classes.has(uri)),
      x: Math.cos(angle) * level * step,
      y: Math.sin(angle) * level * step,
    })

    const kids = children.get(uri) ?? []

    kids.forEach((kid, index) => {
      // De kinderen delen de ruimte van hun ouder. Rond de brand is dat de hele cirkel.
      const offset = kids.length === 1 ? 0 : (index / (kids.length - 1) - 0.5) * spread
      place(kid, angle + offset, spread / Math.max(2, kids.length))
    })
  }

  // De eerste ring verdeelt de hele cirkel. Begin linksboven (-135 graden), zo loopt geen ketting
  // recht naar boven of beneden. Schuine lijnen laten meer plaats voor de tekst.
  const first = children.get(brand) ?? []
  nodes.set(brand, { id: brand, label: label(brand), kind: 'brand', x: 0, y: 0 })
  first.forEach((uri, index) => {
    place(
      uri,
      (-3 * Math.PI) / 4 + (index / first.length) * Math.PI * 2,
      (Math.PI * 2) / first.length / 1.5,
    )
  })

  fit([...nodes.values()])

  const edges = links
    .filter((triple) => nodes.has(triple.subject) && nodes.has(triple.object))
    .map((triple) => ({
      triple,
      from: nodes.get(triple.subject) as GraphNode,
      to: nodes.get(triple.object) as GraphNode,
    }))

  return { nodes: [...nodes.values()], edges, labels }
}

// Rek de schikking uit tot ze van -1 tot 1 gaat, in de breedte en in de hoogte apart.
// Zo vult de graaf de hele tekening, ook als alles naar één kant hangt.
function fit(nodes: GraphNode[]): void {
  const xs = nodes.map((node) => node.x)
  const ys = nodes.map((node) => node.y)

  for (const [values, key] of [
    [xs, 'x'],
    [ys, 'y'],
  ] as const) {
    const min = Math.min(...values)
    const max = Math.max(...values)

    for (const node of nodes) {
      node[key] = max === min ? 0 : ((node[key] - min) / (max - min)) * 2 - 1
    }
  }
}

// De afstand van een punt tot een lijnstuk. Daarmee weet de tekening welke lijn onder de muis ligt.
export function distanceToSegment(
  px: number,
  py: number,
  ax: number,
  ay: number,
  bx: number,
  by: number,
): number {
  const dx = bx - ax
  const dy = by - ay
  const length = dx * dx + dy * dy
  const t = length === 0 ? 0 : Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / length))

  return Math.hypot(px - (ax + t * dx), py - (ay + t * dy))
}
