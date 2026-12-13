<script setup lang="ts">
import { useQuery } from '@pinia/colada'
import type p5 from 'p5'
import { computed, onBeforeUnmount, shallowRef, useTemplateRef, watch } from 'vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import DetailCard from '@/components/molecules/DetailCard.vue'
import {
  buildGraph,
  distanceToSegment,
  fetchFireGraph,
  jsonLdToTriples,
  shortName,
  tripleText,
  type Graph,
  type GraphEdge,
  type GraphNode,
  type NodeKind,
} from '@/lib/graph'

// De graaf rond één brand, getekend met p5.js. Elk bolletje is een URI, elke lijn is één triple.
// Wijs een lijn aan (of klik een triple in de lijst eronder) en je ziet welke triple het is.

const props = defineProps<{
  fireId: number
  caseCode: string
}>()

const HEIGHT = 480
const RADIUS = 9

// Dezelfde kleuren als in styles/config/_colors.scss (plaats = $color-route, oorzaak = $color-cause).
// p5 tekent op een canvas en kent geen SCSS.
const COLORS: Record<NodeKind, string> = {
  brand: '#c2410c',
  plaats: '#1d6fa5',
  oorzaak: '#7c3aed',
  vegetatie: '#2b7a3d',
  wikidata: '#ffffff',
  klasse: '#d6cec5',
}

const LEGEND: { kind: NodeKind; label: string }[] = [
  { kind: 'brand', label: 'Brand' },
  { kind: 'plaats', label: 'Plaats' },
  { kind: 'oorzaak', label: 'Oorzaak' },
  { kind: 'vegetatie', label: 'Vegetatie' },
  { kind: 'wikidata', label: 'Wikidata' },
  { kind: 'klasse', label: 'Klasse' },
]

const { data, status } = useQuery({
  key: () => ['fire-graph', props.fireId],
  query: () => fetchFireGraph(props.fireId),
})

const graph = computed<Graph | null>(() =>
  data.value
    ? buildGraph(
        jsonLdToTriples(data.value.graph),
        `https://wildfire.example/brand/${props.caseCode}`,
      )
    : null,
)

// De lijn of het bolletje onder de muis, of de triple die je in de lijst koos.
// shallowRef: een gewone ref maakt er een kopie (proxy) van, en dan is selected === edge nooit waar.
const hovered = shallowRef<GraphEdge | GraphNode | null>(null)
const selected = shallowRef<GraphEdge | null>(null)
const active = computed(() => hovered.value ?? selected.value)

const activeText = computed(() => {
  const item = active.value

  if (!item) return ''
  if ('triple' in item) return tripleText(item.triple)

  // Een bolletje: zijn URI en zijn naam.
  const name = graph.value?.labels.find((triple) => triple.subject === item.id)

  return name ? tripleText(name) : shortName(item.id)
})

const container = useTemplateRef<HTMLDivElement>('canvas')
let sketch: p5 | null = null
let resize: ResizeObserver | null = null

function isEdge(item: GraphEdge | GraphNode | null): item is GraphEdge {
  return item !== null && 'triple' in item
}

async function draw(current: Graph, element: HTMLDivElement): Promise<void> {
  // p5 pas laden als de graaf getoond wordt. Het is een grote bibliotheek en de rest van de app heeft ze niet nodig.
  const { default: P5 } = await import('p5')

  sketch?.remove()
  sketch = new P5((p: p5) => {
    // Van de schikking (-1 tot 1) naar pixels, met plaats voor de tekst aan de rand.
    const px = (node: GraphNode) => p.width / 2 + node.x * (p.width / 2 - 80)
    const py = (node: GraphNode) => HEIGHT / 2 + node.y * (HEIGHT / 2 - 45)

    // Tekst met een vlak erachter, zodat ze leesbaar blijft boven een lijn.
    function label(
      text: string,
      x: number,
      y: number,
      size: number,
      bold: boolean,
      color: string,
    ): void {
      p.textSize(size)
      p.textStyle(bold ? p.BOLD : p.NORMAL)
      const width = p.textWidth(text) + 6
      p.noStroke()
      p.fill(245, 244, 241, 230)
      p.rect(x - width / 2, y - size / 2 - 2, width, size + 4, 3)
      p.fill(color)
      p.textAlign(p.CENTER, p.CENTER)
      p.text(text, x, y)
    }

    p.setup = () => {
      p.createCanvas(element.clientWidth, HEIGHT)
      p.textFont('Inter, system-ui, sans-serif')
      // Enkel opnieuw tekenen als er iets verandert (muis, keuze in de lijst), niet 60 keer per seconde.
      p.noLoop()
    }

    p.draw = () => {
      p.clear()
      const highlight = active.value
      const isOn = (edge: GraphEdge) =>
        highlight === edge || highlight === edge.from || highlight === edge.to
      const nodeOn = (node: GraphNode) =>
        highlight === node ||
        (isEdge(highlight) && (highlight.from === node || highlight.to === node))
      const predicate = (edge: GraphEdge, on: boolean) =>
        label(
          shortName(edge.triple.predicate),
          (px(edge.from) + px(edge.to)) / 2,
          (py(edge.from) + py(edge.to)) / 2,
          on ? 11 : 10,
          on,
          on ? '#9a3412' : '#8a8178',
        )

      // De volgorde telt: wat later komt, ligt erbovenop. Eerst de gewone lijnen, dan de aangewezen
      // lijnen, dan de bolletjes en de tekst, en de tekst van de aangewezen lijn als allerlaatste.
      const normal = current.edges.filter((edge) => !isOn(edge))
      const marked = current.edges.filter(isOn)

      p.stroke('#d6cec5')
      p.strokeWeight(1.25)
      for (const edge of normal) p.line(px(edge.from), py(edge.from), px(edge.to), py(edge.to))

      p.stroke('#c2410c')
      p.strokeWeight(3)
      for (const edge of marked) p.line(px(edge.from), py(edge.from), px(edge.to), py(edge.to))

      // Op een smal scherm is er geen plaats voor alle predicaten. Dan enkel dat van de aangewezen lijn.
      if (p.width >= 560) for (const edge of normal) predicate(edge, false)

      for (const node of current.nodes) {
        p.stroke(node.kind === 'wikidata' || node.kind === 'klasse' ? '#8a8178' : '#ffffff')
        p.strokeWeight(nodeOn(node) ? 3 : 1.5)
        p.fill(COLORS[node.kind])
        p.circle(px(node), py(node), (node.kind === 'brand' ? RADIUS * 1.6 : RADIUS) * 2)
      }

      for (const node of current.nodes) {
        const size = node.kind === 'brand' ? 13 : 12
        const below = (node.kind === 'brand' ? RADIUS * 1.6 : RADIUS) + 4 + size / 2
        label(
          node.label,
          px(node),
          py(node) + below,
          size,
          nodeOn(node) || node.kind === 'brand',
          '#1f1b16',
        )
      }

      for (const edge of marked) predicate(edge, true)
    }

    p.mouseMoved = () => {
      const x = p.mouseX
      const y = p.mouseY
      const inside = x >= 0 && y >= 0 && x <= p.width && y <= HEIGHT

      const node = current.nodes.find((n) => Math.hypot(px(n) - x, py(n) - y) <= RADIUS + 4)
      const edge = current.edges.find(
        (e) => distanceToSegment(x, y, px(e.from), py(e.from), px(e.to), py(e.to)) <= 5,
      )
      const next = inside ? (node ?? edge ?? null) : null

      if (next !== hovered.value) {
        hovered.value = next
        p.redraw()
      }
    }

    p.mousePressed = () => {
      if (isEdge(hovered.value)) selected.value = hovered.value
    }
  }, element)

  resize?.disconnect()
  resize = new ResizeObserver(() => {
    sketch?.resizeCanvas(element.clientWidth, HEIGHT)
    sketch?.redraw()
  })
  resize.observe(element)
}

watch([graph, container], ([current, element]) => {
  if (current && element) void draw(current, element)
})

// Een keuze in de lijst tekent de lijn opnieuw in het donker.
watch(selected, () => sketch?.redraw())

onBeforeUnmount(() => {
  resize?.disconnect()
  sketch?.remove()
})
</script>

<template>
  <DetailCard
    title="De brand als graaf"
    description="Elk bolletje is een URI, elke lijn is één triple. Wijs een lijn aan om de triple te zien."
  >
    <p v-if="status === 'error'" class="fire-graph_note">De graaf kon niet geladen worden.</p>

    <BaseSkeleton v-else-if="!graph" width="100%" class="fire-graph_skeleton" />

    <template v-else>
      <div
        ref="canvas"
        class="fire-graph_canvas"
        role="img"
        :aria-label="`Graaf van brand ${caseCode} met ${graph.nodes.length} bolletjes en ${graph.edges.length} lijnen. De triples staan in de lijst eronder.`"
        @mouseleave="hovered = null"
      ></div>

      <p class="fire-graph_triple" aria-live="polite">
        <code v-if="activeText">{{ activeText }}</code>
        <span v-else>Wijs een lijn of een bolletje aan.</span>
      </p>

      <ul class="fire-graph_legend" aria-label="Legende">
        <li v-for="item in LEGEND" :key="item.kind">
          <span class="fire-graph_dot" :style="{ backgroundColor: COLORS[item.kind] }"></span>
          {{ item.label }}
        </li>
      </ul>

      <details class="fire-graph_details">
        <summary>Toon de {{ graph.edges.length }} triples achter de lijnen</summary>
        <ul class="fire-graph_triples">
          <li v-for="edge in graph.edges" :key="tripleText(edge.triple)">
            <button
              type="button"
              class="fire-graph_pick"
              :aria-pressed="selected === edge"
              @click="selected = selected === edge ? null : edge"
            >
              <code>{{ tripleText(edge.triple) }}</code>
            </button>
          </li>
        </ul>
      </details>

      <details v-if="data" class="fire-graph_details">
        <summary>Toon SPARQL</summary>
        <pre><code>{{ data.query }}</code></pre>
      </details>
    </template>
  </DetailCard>
</template>

<style scoped lang="scss">
.fire-graph {
  &_canvas {
    width: 100%;
    min-height: 30rem;
    overflow: hidden;
    background-color: $color-surface;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;
  }

  &_skeleton {
    height: 30rem;
  }

  &_triple {
    min-height: 1.5rem;
    color: $color-text-muted;
    overflow-wrap: anywhere;
    @include text-style('small');

    code {
      color: $color-text;
      font-weight: $font-weight-bold;
    }
  }

  &_legend {
    display: flex;
    flex-wrap: wrap;
    gap: spacing(2) spacing(4);
    margin: 0;
    padding: 0;
    list-style: none;
    @include text-style('small');

    li {
      display: inline-flex;
      align-items: center;
      gap: spacing(1);
    }
  }

  &_dot {
    width: 0.75rem;
    height: 0.75rem;
    border: 0.0625rem solid $color-text-muted;
    border-radius: 50%;
  }

  &_details {
    summary {
      cursor: pointer;
      font-weight: 600;
    }

    pre {
      margin-top: spacing(2);
      padding: spacing(3);
      overflow-x: auto;
      background-color: $color-surface;
      border: 0.0625rem solid $color-border;
      border-radius: $radius-md;
      @include text-style('small');
    }
  }

  &_triples {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    margin-top: spacing(2);
    padding: 0;
    list-style: none;
  }

  &_pick {
    width: 100%;
    padding: spacing(1) spacing(2);
    text-align: left;
    overflow-wrap: anywhere;
    background: none;
    border: 0.0625rem solid transparent;
    border-radius: $radius-sm;
    cursor: pointer;
    @include text-style('small');

    &:hover,
    &[aria-pressed='true'] {
      background-color: $color-primary-light;
      border-color: $color-primary;
    }

    &:focus-visible {
      @include focus-ring;
    }
  }

  &_note {
    color: $color-text-muted;
    @include text-style('small');
  }
}
</style>
