<script setup lang="ts">
import {
  TooltipContent,
  TooltipPortal,
  TooltipProvider,
  TooltipRoot,
  TooltipTrigger,
} from 'reka-ui'
import { computed } from 'vue'
import { useMediaQuery } from '@/composables/useMediaQuery'
import { COMPACT_MAP_QUERY } from '@/constants/map'

defineOptions({ inheritAttrs: false })

const props = defineProps<{
  label: string
  tooltipSide?: 'top' | 'right' | 'bottom' | 'left'
}>()

const compact = useMediaQuery(COMPACT_MAP_QUERY)
const side = computed(() => props.tooltipSide ?? (compact.value ? 'bottom' : 'left'))
</script>

<template>
  <TooltipProvider :delay-duration="400" disable-hoverable-content>
    <TooltipRoot>
      <TooltipTrigger as-child>
        <button v-bind="$attrs" type="button" class="icon-button" :aria-label="label">
          <slot />
        </button>
      </TooltipTrigger>
      <TooltipPortal>
        <TooltipContent class="tooltip" :side="side" :side-offset="6" :collision-padding="8">
          {{ label }}
        </TooltipContent>
      </TooltipPortal>
    </TooltipRoot>
  </TooltipProvider>
</template>

<style scoped lang="scss">
.icon-button {
  @include flex-center;
  flex-shrink: 0;
  width: $control-size;
  height: $control-size;
  color: $color-text;
  background-color: $color-white;
  border: 0.0625rem solid $color-border;
  border-radius: $radius-md;
  transition:
    color $transition-fast,
    background-color $transition-fast,
    border-color $transition-fast;

  &:hover {
    color: $color-primary-dark;
    border-color: $color-primary;
  }

  &[aria-haspopup][aria-expanded='true'],
  &[aria-pressed='true'] {
    color: $color-primary-dark;
    background-color: $color-primary-light;
    border-color: $color-primary;
  }

  :slotted(svg) {
    width: 1.25rem;
    height: 1.25rem;
  }
}
</style>

<style lang="scss">
[data-reka-popper-content-wrapper]:has(> .tooltip) {
  pointer-events: none;
}

.tooltip {
  z-index: $z-popover;
  pointer-events: none;
  max-width: 16rem;
  padding: spacing(1) spacing(2);
  color: $color-white;
  background-color: $color-text;
  border-radius: $radius-sm;
  @include text-style('small');
}
</style>
