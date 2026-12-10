<script setup lang="ts">
import { VisuallyHidden } from 'reka-ui'
import { Minus, PanelLeftOpen, Plus } from '@lucide/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue'
import AppLogo from '@/components/atoms/AppLogo.vue'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import SkipLink from '@/components/atoms/SkipLink.vue'
import LanguageSwitcher from '@/components/molecules/LanguageSwitcher.vue'
import MapLayerMenu from '@/components/molecules/MapLayerMenu.vue'
import MapLocateButton from '@/components/molecules/MapLocateButton.vue'
import MapPanMenu from '@/components/molecules/MapPanMenu.vue'
import FireDetailPanel from '@/components/organisms/FireDetailPanel.vue'
import MapFilterPanel from '@/components/organisms/MapFilterPanel.vue'
import MapHelpDialog from '@/components/organisms/MapHelpDialog.vue'
import TheMap from '@/components/organisms/TheMap.vue'
import { useGeolocation } from '@/composables/useGeolocation'
import { useMediaQuery } from '@/composables/useMediaQuery'
import { DEFAULT_BASE_LAYER, DEFAULT_OVERLAYS } from '@/constants/map'
import { useFireCasesStore } from '@/stores/fireCases'
import { useFireFiltersStore } from '@/stores/fireFilters'
import type { BaseLayerName, MapOverlays } from '@/types/map'

const { activeCount } = storeToRefs(useFireFiltersStore())
const { fireCases, fires, count, isLoading, hasError } = storeToRefs(useFireCasesStore())
const location = useGeolocation()
const wide = useMediaQuery('(min-width: 48rem)')
const roomy = useMediaQuery('(min-width: 64rem)')

const baseLayer = ref<BaseLayerName>(DEFAULT_BASE_LAYER)
const overlays = ref<MapOverlays>({ ...DEFAULT_OVERLAYS })

const panelOpen = ref(wide.value)
const map = useTemplateRef<InstanceType<typeof TheMap>>('map')
const panel = useTemplateRef<InstanceType<typeof MapFilterPanel>>('panel')
const start = useTemplateRef<HTMLElement>('start')
const detail = useTemplateRef<InstanceType<typeof FireDetailPanel>>('detail')

const selectedId = ref<number | null>(null)
const detailOpen = ref(false)
const selectedFire = computed(() =>
  detailOpen.value ? (fires.value.find((fire) => fire.id === selectedId.value) ?? null) : null,
)

function byPointer(event?: MouseEvent): boolean {
  return (event?.detail ?? 0) > 0
}

async function setPanel(open: boolean, event?: MouseEvent): Promise<void> {
  panelOpen.value = open

  if (open && !roomy.value) detailOpen.value = false
  await nextTick()

  if (byPointer(event) && (wide.value || !open)) {
    map.value?.focus()
  } else if (open) {
    panel.value?.focus()
  } else {
    start.value?.querySelector('button')?.focus()
  }
}

function closePanelOnSmallScreen(): void {
  if (!wide.value && panelOpen.value) {
    void setPanel(false)
  }
}

async function openFire(id: number): Promise<void> {
  selectedId.value = id
  detailOpen.value = true

  if (wide.value && !roomy.value) panelOpen.value = false
  if (wide.value) return

  await nextTick()
  detail.value?.focus()
}

async function closeFire(): Promise<void> {
  selectedId.value = null
  detailOpen.value = false
  await nextTick()
  map.value?.focus()
}

function zoomMap(delta: number, event: MouseEvent): void {
  map.value?.zoom(delta)

  if (byPointer(event)) map.value?.focus()
}

async function zoomToFire(id: number): Promise<void> {
  if (!wide.value) {
    detailOpen.value = false
    await nextTick()
  }

  map.value?.focus()
  map.value?.zoomToFire(id)
}

watch(fires, (list) => {
  if (selectedId.value === null || isLoading.value) return

  if (!list.some((fire) => fire.id === selectedId.value)) {
    selectedId.value = null
    detailOpen.value = false
  }
})

watch(wide, (isWide) => {
  panelOpen.value = isWide
})
</script>

<template>
  <section class="map-page">
    <SkipLink target="map-view" @click="closePanelOnSmallScreen">Naar de kaart</SkipLink>

    <VisuallyHidden as="h1">Fictieve natuurbranden</VisuallyHidden>

    <MapFilterPanel
      ref="panel"
      :open="panelOpen"
      @close="(event) => setPanel(false, event)"
      @keydown.esc="closePanelOnSmallScreen"
    />

    <div class="map-page_map" :inert="(!wide && (panelOpen || selectedFire !== null)) || undefined">
      <TheMap
        ref="map"
        :base-layer="baseLayer"
        :overlays="overlays"
        :position="location.position.value"
        :fire-cases="fireCases"
        :selected="selectedId"
        @select="openFire"
      />

      <VisuallyHidden as="p" role="status">
        <template v-if="isLoading">Branden laden…</template>
        <template v-else-if="hasError">De branden konden niet geladen worden.</template>
        <template v-else>{{ count }} branden op de kaart.</template>
      </VisuallyHidden>

      <div ref="start" class="map-page_start">
        <template v-if="!panelOpen">
          <BaseButton
            variant="secondary"
            class="map-page_open"
            aria-controls="map-filters"
            aria-expanded="false"
            @click="setPanel(true, $event)"
          >
            <PanelLeftOpen aria-hidden="true" />
            Filters
            <span v-if="activeCount" class="map-page_count">
              {{ activeCount }}<VisuallyHidden> actief</VisuallyHidden>
            </span>
          </BaseButton>
          <div class="map-page_brand"><AppLogo /></div>
        </template>
      </div>

      <div class="map-page_end">
        <div class="map-page_account">
          <LanguageSwitcher />
        </div>

        <div class="map-page_tools" role="group" aria-label="Kaartbediening">
          <div class="map-page_zoom" role="group" aria-label="Zoomen">
            <BaseIconButton label="Inzoomen" @click="zoomMap(1, $event)">
              <Plus aria-hidden="true" />
            </BaseIconButton>
            <BaseIconButton label="Uitzoomen" @click="zoomMap(-1, $event)">
              <Minus aria-hidden="true" />
            </BaseIconButton>
          </div>
          <MapPanMenu @pan="(x, y) => map?.pan(x, y)" />
          <MapLayerMenu v-model:base-layer="baseLayer" v-model:overlays="overlays" />
          <MapLocateButton
            :status="location.status.value"
            :error="location.error.value"
            @toggle="location.toggle"
            @dismiss="location.stop"
          />
          <MapHelpDialog />
        </div>
      </div>
    </div>

    <FireDetailPanel ref="detail" :fire="selectedFire" @close="closeFire" @zoom="zoomToFire" />
  </section>
</template>

<style scoped lang="scss">
.map-page {
  position: fixed;
  inset: 0;
  display: flex;
  overflow: hidden;

  &_map {
    position: relative;
    flex: 1;
    min-width: 0;
  }

  &_start,
  &_end {
    position: absolute;
    top: spacing(3);
    z-index: $z-map-control;
    display: flex;
    pointer-events: none;

    :deep(> *),
    > * {
      pointer-events: auto;
    }
  }

  &_start {
    left: spacing(3);
    flex-wrap: wrap;
    align-items: flex-start;
    gap: spacing(2);
    max-width: calc(100% - #{27.5rem});
  }

  &_end {
    right: spacing(3);
    flex-direction: column;
    align-items: flex-end;
    gap: spacing(3);
  }

  &_open {
    height: $control-size;
    box-shadow: $shadow-md;

    svg {
      width: 1.25rem;
      height: 1.25rem;
    }
  }

  &_count {
    @include flex-center;
    min-width: 1.25rem;
    height: 1.25rem;
    padding-inline: spacing(1);
    font-size: 0.75rem;
    background-color: $color-primary-light;
    border-radius: $radius-pill;
  }

  &_brand {
    display: none;

    @include respond-to('lg') {
      @include floating-panel;
      display: flex;
      align-items: center;
      padding: spacing(1) spacing(3);
    }
  }

  &_account {
    display: flex;
    gap: spacing(2);
  }

  &_tools {
    display: flex;
    flex-direction: column;
    gap: spacing(2);

    @include short-screen {
      flex-direction: row;
      flex-wrap: wrap;
      justify-content: flex-end;
    }
  }

  &_zoom {
    display: flex;
    flex-direction: column;
    gap: spacing(1);

    @include short-screen {
      flex-direction: row;
    }

    :deep(> button) {
      box-shadow: $shadow-md;
    }
  }
}
</style>
