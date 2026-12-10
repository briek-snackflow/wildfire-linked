<script setup lang="ts">
import { VisuallyHidden } from 'reka-ui'
import { computed, useId, useTemplateRef } from 'vue'
import ChartTable from '@/components/molecules/ChartTable.vue'
import DetailCard from '@/components/molecules/DetailCard.vue'
import { useElementWidth } from '@/composables/useElementWidth'
import { formatArea } from '@/helpers/format'
import type { FireListItem } from '@/types/fires'

const HEIGHT = 150
const AXIS = HEIGHT - 22
const MARGIN = { left: 20, right: 20, top: 24 }
const RADIUS = 4
const OWN_RADIUS = 6

const props = defineProps<{
  fireId: number
  area: number | null
  fires: FireListItem[]
}>()

const chart = useTemplateRef<HTMLElement>('chart')
const width = useElementWidth(chart)
const summaryId = useId()

const known = computed(() =>
  props.fires
    .filter((fire): fire is FireListItem & { area_ha: number } => (fire.area_ha ?? 0) > 0)
    .sort((a, b) => a.area_ha - b.area_ha),
)

const others = computed(() => known.value.filter((fire) => fire.id !== props.fireId))

const share = computed(() => {
  const area = props.area

  if (area === null || others.value.length === 0) return null

  const smaller = others.value.filter((fire) => fire.area_ha < area).length

  return Math.round((smaller / others.value.length) * 100)
})

const median = computed(() => {
  const areas = known.value.map((fire) => fire.area_ha)
  const middle = Math.floor(areas.length / 2)

  if (areas.length === 0) return null

  return areas.length % 2 ? areas[middle]! : (areas[middle - 1]! + areas[middle]!) / 2
})

const domain = computed(() => {
  const areas = [...known.value.map((fire) => fire.area_ha), ...(props.area ? [props.area] : [])]

  if (areas.length === 0) return [0, 1]

  const low = Math.floor(Math.log10(Math.min(...areas)))
  const high = Math.ceil(Math.log10(Math.max(...areas)))

  return [low, Math.max(high, low + 1)]
})

function x(area: number): number {
  const [low, high] = domain.value as [number, number]
  const inner = width.value - MARGIN.left - MARGIN.right

  return MARGIN.left + ((Math.log10(area) - low) / (high - low)) * inner
}

const baseline = AXIS - 22

const dots = computed(() => {
  const rows: number[] = []

  return others.value.map((fire) => {
    const cx = x(fire.area_ha)
    let row = rows.findIndex((last) => cx - last >= RADIUS * 2 + 2)

    if (row === -1) row = rows.length
    rows[row] = cx

    return {
      fire,
      cx,
      cy: Math.max(MARGIN.top + RADIUS, baseline - row * (RADIUS * 2 + 2)),
    }
  })
})

const ticks = computed(() => {
  const [low, high] = domain.value as [number, number]

  return Array.from({ length: high - low + 1 }, (_, index) => 10 ** (low + index)).map((value) => ({
    value,
    x: x(value),
    label: formatArea(value),
  }))
})

const own = computed(() => (props.area ? { cx: x(props.area), cy: baseline } : null))

const summary = computed(() => {
  if (props.area === null) return 'Van deze brand is de oppervlakte niet gekend.'
  if (share.value === null) return 'Er zijn nog geen andere branden met een gekende oppervlakte.'

  return `Groter dan ${share.value}% van de ${others.value.length} andere branden met een gekende oppervlakte.`
})

function title(fire: FireListItem & { area_ha: number }): string {
  return `${fire.case_code}, ${fire.municipality.name}: ${formatArea(fire.area_ha)}`
}
</script>

<template>
  <DetailCard title="Oppervlakte vergeleken">
    <p :id="summaryId" class="comparison_summary">
      <template v-if="share !== null">
        Groter dan <strong>{{ share }}%</strong> van de {{ others.length }} andere branden met een
        gekende oppervlakte.
      </template>
      <template v-else>{{ summary }}</template>
    </p>

    <div ref="chart" class="comparison_chart">
      <svg
        v-if="known.length > 0"
        :width="width"
        :height="HEIGHT"
        role="img"
        :aria-labelledby="summaryId"
      >
        <line
          :x1="MARGIN.left"
          :x2="width - MARGIN.right"
          :y1="AXIS"
          :y2="AXIS"
          class="comparison_axis"
        />
        <g v-for="tick in ticks" :key="tick.value">
          <line :x1="tick.x" :x2="tick.x" :y1="AXIS" :y2="AXIS + 4" class="comparison_axis" />
          <text :x="tick.x" :y="HEIGHT - 6" text-anchor="middle" class="comparison_tick">
            {{ tick.label }}
          </text>
        </g>

        <g v-if="median">
          <line
            :x1="x(median)"
            :x2="x(median)"
            :y1="MARGIN.top - 6"
            :y2="AXIS"
            class="comparison_median"
          />
          <text :x="x(median)" :y="MARGIN.top - 10" text-anchor="middle" class="comparison_tick">
            mediaan
          </text>
        </g>

        <circle
          v-for="dot in dots"
          :key="dot.fire.id"
          :cx="dot.cx"
          :cy="dot.cy"
          :r="RADIUS"
          class="comparison_dot"
        >
          <title>{{ title(dot.fire) }}</title>
        </circle>

        <g v-if="own">
          <circle :cx="own.cx" :cy="own.cy" :r="OWN_RADIUS" class="comparison_own">
            <title>Deze brand: {{ formatArea(area!) }}</title>
          </circle>
          <text
            :x="own.cx"
            :y="own.cy + OWN_RADIUS + 12"
            :text-anchor="own.cx > width - 60 ? 'end' : own.cx < 60 ? 'start' : 'middle'"
            class="comparison_label"
          >
            deze brand
          </text>
        </g>
      </svg>
    </div>

    <ChartTable v-if="known.length > 0" caption="Oppervlakte van alle branden">
      <thead>
        <tr>
          <th scope="col">Brand</th>
          <th scope="col">Gemeente</th>
          <th scope="col" class="is-number">Oppervlakte</th>
        </tr>
      </thead>
      <tbody>
        <tr
          v-for="fire in [...known].reverse()"
          :key="fire.id"
          :class="{ 'is-current': fire.id === fireId }"
        >
          <td>
            {{ fire.case_code }}
            <VisuallyHidden v-if="fire.id === fireId">(deze brand)</VisuallyHidden>
          </td>
          <td>{{ fire.municipality.name }}</td>
          <td class="is-number">{{ formatArea(fire.area_ha) }}</td>
        </tr>
      </tbody>
    </ChartTable>
  </DetailCard>
</template>

<style scoped lang="scss">
.comparison {
  &_summary {
    @include text-style('small');
  }

  &_chart {
    width: 100%;
    overflow: hidden;

    svg {
      display: block;
      overflow: visible;
    }
  }

  &_axis {
    stroke: $color-border-strong;
    stroke-width: 1;
  }

  &_tick {
    fill: $color-text-muted;
    font-size: 0.6875rem;
  }

  &_median {
    stroke: $color-text-muted;
    stroke-width: 1;
    stroke-dasharray: 3 3;
  }

  &_dot {
    fill: $color-border-strong;
    stroke: $color-white;
    stroke-width: 1;
  }

  &_own {
    fill: $color-primary;
    stroke: $color-white;
    stroke-width: 2;
  }

  &_label {
    fill: $color-text;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
  }
}
</style>
