<script setup lang="ts">
import { ArrowDown, ArrowLeft, ArrowRight, ArrowUp, Move } from '@lucide/vue'
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import { useMediaQuery } from '@/composables/useMediaQuery'
import { COMPACT_MAP_QUERY } from '@/constants/map'

const emit = defineEmits<{
  pan: [x: number, y: number]
}>()

const compact = useMediaQuery(COMPACT_MAP_QUERY)

const directions = [
  { label: 'Kaart naar boven verplaatsen', icon: ArrowUp, x: 0, y: 1, area: 'up' },
  { label: 'Kaart naar links verplaatsen', icon: ArrowLeft, x: -1, y: 0, area: 'left' },
  { label: 'Kaart naar rechts verplaatsen', icon: ArrowRight, x: 1, y: 0, area: 'right' },
  { label: 'Kaart naar beneden verplaatsen', icon: ArrowDown, x: 0, y: -1, area: 'down' },
]
</script>

<template>
  <PopoverRoot>
    <PopoverTrigger as-child>
      <BaseIconButton class="pan_toggle" label="Kaart verplaatsen">
        <Move aria-hidden="true" />
      </BaseIconButton>
    </PopoverTrigger>

    <PopoverPortal>
      <PopoverContent
        class="pan_panel"
        :side="compact ? 'bottom' : 'left'"
        :align="compact ? 'end' : 'start'"
        :side-offset="8"
        :collision-padding="12"
        aria-label="Kaart verplaatsen"
      >
        <BaseIconButton
          v-for="direction in directions"
          :key="direction.area"
          class="pan_button"
          :class="`pan_button--${direction.area}`"
          :label="direction.label"
          tooltip-side="top"
          @click="emit('pan', direction.x, direction.y)"
        >
          <component :is="direction.icon" aria-hidden="true" />
        </BaseIconButton>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<style scoped lang="scss">
.pan {
  &_toggle {
    box-shadow: $shadow-md;
  }

  &_button {
    @each $area in (up, left, right, down) {
      &--#{$area} {
        grid-area: $area;
      }
    }
  }
}
</style>

<style lang="scss">
.pan_panel {
  @include floating-panel;
  z-index: $z-popover;
  display: grid;
  grid-template-areas:
    '. up .'
    'left . right'
    '. down .';
  gap: spacing(1);
  padding: spacing(2);

  @include compact-map {
    grid-template-areas: 'left up down right';
  }
}
</style>
