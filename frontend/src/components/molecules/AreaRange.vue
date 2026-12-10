<script setup lang="ts">
import {
  Label,
  NumberFieldInput,
  NumberFieldRoot,
  SliderRange,
  SliderRoot,
  SliderThumb,
  SliderTrack,
} from 'reka-ui'
import { computed, useId } from 'vue'

const minArea = defineModel<string>('min', { required: true })
const maxArea = defineModel<string>('max', { required: true })

const STEPS = [0, 0.5, 1, 2, 5, 10, 25, 50, 100, 500, 1000]
const LAST = STEPS.length - 1
const FORMAT = { maximumFractionDigits: 2 }
const number = new Intl.NumberFormat('nl-BE', FORMAT)
const minId = useId()
const maxId = useId()

function parse(value: string): number | null {
  const parsed = Number(value.trim().replace(',', '.'))

  return value.trim() !== '' && Number.isFinite(parsed) && parsed >= 0 ? parsed : null
}

const min = computed({
  get: () => parse(minArea.value),
  set: (next: number | null) => {
    minArea.value = next === null || next <= 0 ? '' : String(next)
  },
})

const max = computed({
  get: () => parse(maxArea.value),
  set: (next: number | null) => {
    maxArea.value = next === null ? '' : String(next)
  },
})

function lowIndex(value: number | null): number {
  return value === null
    ? 0
    : STEPS.reduce((found, step, index) => (step <= value ? index : found), 0)
}

function highIndex(value: number | null): number {
  const index = value === null ? -1 : STEPS.findIndex((step) => step >= value)

  return index === -1 ? LAST : index
}

const slider = computed({
  get: () => [lowIndex(min.value), highIndex(max.value)],
  set: ([low = 0, high = LAST]: number[]) => {
    const [currentLow, currentHigh] = slider.value

    if (low !== currentLow) min.value = STEPS[low] ?? 0
    if (high !== currentHigh) max.value = high === LAST ? null : (STEPS[high] ?? null)
  },
})

const minText = computed(() => `${number.format(min.value ?? 0)} ha`)
const maxText = computed(() =>
  max.value === null
    ? `${number.format(STEPS[LAST] ?? 0)} ha of meer`
    : `${number.format(max.value)} ha`,
)
</script>

<template>
  <div class="area">
    <SliderRoot
      v-model="slider"
      class="area_slider"
      :min="0"
      :max="LAST"
      :step="1"
      :min-steps-between-thumbs="1"
    >
      <SliderTrack class="area_track">
        <SliderRange class="area_range" />
      </SliderTrack>
      <SliderThumb class="area_thumb" aria-label="Minimum oppervlakte" :aria-valuetext="minText" />
      <SliderThumb class="area_thumb" aria-label="Maximum oppervlakte" :aria-valuetext="maxText" />
    </SliderRoot>

    <div class="area_fields">
      <div class="area_field">
        <Label :for="minId">Minimum (ha)</Label>
        <NumberFieldRoot
          :id="minId"
          v-model="min"
          :min="0"
          :max="max ?? undefined"
          :step="0.1"
          :format-options="FORMAT"
          locale="nl-BE"
        >
          <NumberFieldInput class="area_input" placeholder="0" />
        </NumberFieldRoot>
      </div>

      <div class="area_field">
        <Label :for="maxId">Maximum (ha)</Label>
        <NumberFieldRoot
          :id="maxId"
          v-model="max"
          :min="min ?? 0"
          :step="0.1"
          :format-options="FORMAT"
          locale="nl-BE"
        >
          <NumberFieldInput class="area_input" placeholder="Geen" />
        </NumberFieldRoot>
      </div>
    </div>
  </div>
</template>

<style scoped lang="scss">
.area {
  display: flex;
  flex-direction: column;
  gap: spacing(3);

  &_slider {
    position: relative;
    display: flex;
    align-items: center;
    height: 2rem;
    margin: 0 spacing(3);
    touch-action: none;
    user-select: none;
  }

  &_track {
    position: relative;
    flex-grow: 1;
    height: 0.25rem;
    background-color: $color-border;
    border-radius: $radius-pill;
  }

  &_range {
    position: absolute;
    height: 100%;
    background-color: $color-primary;
    border-radius: $radius-pill;
  }

  &_thumb {
    display: block;
    width: 1.5rem;
    height: 1.5rem;
    background-color: $color-white;
    border: 0.125rem solid $color-primary;
    border-radius: 50%;
    box-shadow: $shadow-sm;
    cursor: grab;

    &:focus-visible {
      @include focus-ring;
    }
  }

  &_fields {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: spacing(3);
  }

  &_field {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    @include text-style('small');
  }

  &_input {
    width: 100%;
    padding: spacing(2) spacing(3);
    color: $color-text;
    background-color: $color-white;
    border: 0.0625rem solid $color-border-strong;
    border-radius: $radius-md;
    @include text-style('small');

    &:focus-visible {
      @include focus-ring;
    }
  }
}
</style>
