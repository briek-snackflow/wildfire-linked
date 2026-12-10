<script setup lang="ts">
import { Layers } from '@lucide/vue'
import { PopoverContent, PopoverPortal, PopoverRoot, PopoverTrigger } from 'reka-ui'
import BaseCheckbox from '@/components/atoms/BaseCheckbox.vue'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import BaseRadioGroup from '@/components/atoms/BaseRadioGroup.vue'
import { useMediaQuery } from '@/composables/useMediaQuery'
import { BASE_LAYER_OPTIONS, OVERLAY_OPTIONS, COMPACT_MAP_QUERY } from '@/constants/map'
import type { BaseLayerName, MapOverlays, OverlayName } from '@/types/map'

const baseLayer = defineModel<BaseLayerName>('baseLayer', { required: true })
const overlays = defineModel<MapOverlays>('overlays', { required: true })
const compact = useMediaQuery(COMPACT_MAP_QUERY)

function setOverlay(name: OverlayName, visible: boolean | undefined): void {
  overlays.value = { ...overlays.value, [name]: visible === true }
}
</script>

<template>
  <PopoverRoot>
    <PopoverTrigger as-child>
      <BaseIconButton class="layers_toggle" label="Kaartlagen">
        <Layers aria-hidden="true" />
      </BaseIconButton>
    </PopoverTrigger>

    <PopoverPortal>
      <PopoverContent
        class="layers_panel"
        :side="compact ? 'bottom' : 'left'"
        :align="compact ? 'end' : 'start'"
        :side-offset="8"
        :collision-padding="12"
        aria-label="Kaartlagen"
      >
        <BaseRadioGroup v-model="baseLayer" label="Ondergrond" :options="BASE_LAYER_OPTIONS" />

        <fieldset class="layers_group">
          <legend class="layers_legend">Lagen erbovenop</legend>
          <BaseCheckbox
            v-for="option in OVERLAY_OPTIONS"
            :key="option.value"
            :model-value="overlays[option.value]"
            :label="option.label"
            :hint="option.hint"
            :disabled="option.value === 'placeNames' && baseLayer !== 'satellite'"
            @update:model-value="setOverlay(option.value, $event)"
          />
        </fieldset>
      </PopoverContent>
    </PopoverPortal>
  </PopoverRoot>
</template>

<style scoped lang="scss">
.layers {
  &_toggle {
    box-shadow: $shadow-md;
  }

  &_group {
    margin: 0;
    padding: 0;
    border: 0;
  }

  &_legend {
    margin-bottom: spacing(1);
    padding: 0;
    color: $color-text-muted;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }
}
</style>

<style lang="scss">
.layers_panel {
  @include floating-panel;
  z-index: $z-popover;
  display: flex;
  flex-direction: column;
  gap: spacing(3);
  width: min(16rem, var(--reka-popover-content-available-width));
  max-height: var(--reka-popover-content-available-height);
  padding: spacing(3) spacing(4);
  overflow-y: auto;
}
</style>
