<script setup lang="ts">
import { VisuallyHidden } from 'reka-ui'
import { computed, useId, useTemplateRef } from 'vue'
import ChartTable from '@/components/molecules/ChartTable.vue'
import { useElementWidth } from '@/composables/useElementWidth'

export interface Bar {
  key: string
  label: string
  name: string
  value: number
  current?: boolean
}

const HEIGHT = 180
const MARGIN = { left: 28, right: 8, top: 20, bottom: 26 }
const CORNER = 4

const props = defineProps<{
  bars: Bar[]
  summary: string
  caption: string
  column: string
  unit: string
  currentNote?: string
}>()

const chart = useTemplateRef<HTMLElement>('chart')
const width = useElementWidth(chart)
const summaryId = useId()

const highest = computed(() => Math.max(1, ...props.bars.map((bar) => bar.value)))
const step = computed(() => Math.max(1, Math.ceil(highest.value / 3)))
const max = computed(() => step.value * Math.ceil(highest.value / step.value))
const plotHeight = HEIGHT - MARGIN.top - MARGIN.bottom
const band = computed(
  () => (width.value - MARGIN.left - MARGIN.right) / Math.max(1, props.bars.length),
)

function y(value: number): number {
  return MARGIN.top + plotHeight - (value / max.value) * plotHeight
}

const ticks = computed(() =>
  Array.from({ length: max.value / step.value + 1 }, (_, index) => index * step.value),
)

const shapes = computed(() =>
  props.bars.map((bar, index) => {
    const barWidth = Math.min(28, band.value * 0.6)
    const left = MARGIN.left + band.value * index + (band.value - barWidth) / 2
    const top = y(bar.value)
    const bottom = MARGIN.top + plotHeight
    const corner = Math.min(CORNER, barWidth / 2, bottom - top)
    const path =
      bar.value === 0
        ? ''
        : [
            `M${left},${bottom}`,
            `V${top + corner}`,
            `Q${left},${top} ${left + corner},${top}`,
            `H${left + barWidth - corner}`,
            `Q${left + barWidth},${top} ${left + barWidth},${top + corner}`,
            `V${bottom}`,
            'Z',
          ].join(' ')

    return { ...bar, path, center: left + barWidth / 2, top }
  }),
)
</script>

<template>
  <div class="bar-chart">
    <p :id="summaryId" class="bar-chart_summary">{{ summary }}</p>
    <div ref="chart" class="bar-chart_plot">
      <svg :width="width" :height="HEIGHT" role="img" :aria-labelledby="summaryId">
        <g v-for="tick in ticks" :key="tick">
          <line
            :x1="MARGIN.left"
            :x2="width - MARGIN.right"
            :y1="y(tick)"
            :y2="y(tick)"
            class="bar-chart_grid"
          />
          <text :x="MARGIN.left - 8" :y="y(tick) + 4" text-anchor="end" class="bar-chart_tick">
            {{ tick }}
          </text>
        </g>

        <g v-for="bar in shapes" :key="bar.key">
          <path
            v-if="bar.path"
            :d="bar.path"
            class="bar-chart_bar"
            :class="{ 'bar-chart_bar--current': bar.current }"
          >
            <title>{{ bar.name }}: {{ bar.value }} {{ unit }}</title>
          </path>
          <text
            v-if="bar.current"
            :x="bar.center"
            :y="bar.top - 6"
            text-anchor="middle"
            class="bar-chart_value"
          >
            {{ bar.value }}
          </text>
          <text
            :x="bar.center"
            :y="HEIGHT - 6"
            text-anchor="middle"
            class="bar-chart_tick"
            :class="{ 'bar-chart_tick--current': bar.current }"
          >
            {{ bar.label }}
          </text>
        </g>
      </svg>
    </div>

    <ChartTable :caption="caption">
      <thead>
        <tr>
          <th scope="col">{{ column }}</th>
          <th scope="col" class="is-number">Branden</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="bar in bars" :key="bar.key" :class="{ 'is-current': bar.current }">
          <td>
            {{ bar.name }}
            <VisuallyHidden v-if="bar.current && currentNote">({{ currentNote }})</VisuallyHidden>
          </td>
          <td class="is-number">{{ bar.value }}</td>
        </tr>
      </tbody>
    </ChartTable>
  </div>
</template>

<style scoped lang="scss">
.bar-chart {
  display: flex;
  flex-direction: column;
  gap: spacing(3);

  &_summary {
    color: $color-text-muted;
    @include text-style('small');
  }

  &_plot {
    width: 100%;
    overflow: hidden;

    svg {
      display: block;
    }
  }

  &_grid {
    stroke: $color-border;
    stroke-width: 1;
  }

  &_tick {
    fill: $color-text-muted;
    font-size: 0.6875rem;

    &--current {
      fill: $color-text;
      font-weight: $font-weight-bold;
    }
  }

  &_value {
    fill: $color-text;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
  }

  &_bar {
    fill: $color-border-strong;

    &--current {
      fill: $color-primary;
    }
  }
}
</style>
