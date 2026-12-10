<script setup lang="ts">
import { PanelLeftClose, RotateCcw, Rss } from '@lucide/vue'
import { storeToRefs } from 'pinia'
import { AccordionRoot, VisuallyHidden } from 'reka-ui'
import { computed, ref, useTemplateRef, watch } from 'vue'
import AppLogo from '@/components/atoms/AppLogo.vue'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseCombobox from '@/components/atoms/BaseCombobox.vue'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import BaseSelect from '@/components/atoms/BaseSelect.vue'
import AreaRange from '@/components/molecules/AreaRange.vue'
import FireList from '@/components/molecules/FireList.vue'
import FilterCheckboxGroup from '@/components/molecules/FilterCheckboxGroup.vue'
import FilterField from '@/components/molecules/FilterField.vue'
import FilterGroup from '@/components/molecules/FilterGroup.vue'
import PeriodPicker from '@/components/molecules/PeriodPicker.vue'
import { DEFAULT_PERIOD, REGION_OPTIONS } from '@/constants/filters'
import { useFireCasesStore } from '@/stores/fireCases'
import { useFireFiltersStore } from '@/stores/fireFilters'
import { useLookupsStore } from '@/stores/lookups'
import type { SelectOption } from '@/types/filters'

defineProps<{
  open: boolean
}>()

const emit = defineEmits<{
  close: [event: MouseEvent]
}>()

const filterStore = useFireFiltersStore()
const { filters, activeCount } = storeToRefs(filterStore)
const { fires, sparql } = storeToRefs(useFireCasesStore())
const { provinceOptions, municipalityOptions, causeOptions, vegetationOptions } = storeToRefs(
  useLookupsStore(),
)
const panel = useTemplateRef<HTMLElement>('panel')

const active = computed<Record<string, number>>(() => ({
  period: filters.value.period === DEFAULT_PERIOD ? 0 : 1,
  location:
    filters.value.regions.length +
    (filters.value.province ? 1 : 0) +
    (filters.value.municipality ? 1 : 0),
  cause: filters.value.cause ? 1 : 0,
  vegetation: filters.value.vegetation ? 1 : 0,
  area: filters.value.minArea || filters.value.maxArea ? 1 : 0,
}))

const openGroups = ref(
  Object.entries(active.value)
    .filter(([group, count]) => count > 0 || ['period', 'location'].includes(group))
    .map(([group]) => group),
)

const status = computed(() => {
  if (activeCount.value === 0) return 'Geen filters actief'

  return activeCount.value === 1 ? '1 filter actief' : `${activeCount.value} filters actief`
})

// Past een gekozen gemeente niet meer bij het gewest of de provincie, dan valt die keuze weg.
watch(municipalityOptions, (options: SelectOption[]) => {
  const chosen = filters.value.municipality

  if (chosen && !options.some((option) => option.value === chosen)) {
    filters.value.municipality = ''
  }
})

function focus(): void {
  panel.value?.querySelector('button')?.focus()
}

defineExpose({ focus })
</script>

<template>
  <aside
    id="map-filters"
    ref="panel"
    class="filter-panel"
    :class="{ 'filter-panel--closed': !open }"
    aria-label="Filteren en sorteren"
  >
    <header class="filter-panel_head">
      <BaseIconButton
        class="filter-panel_close"
        label="Filters inklappen"
        tooltip-side="right"
        aria-controls="map-filters"
        aria-expanded="true"
        @click="emit('close', $event)"
      >
        <PanelLeftClose aria-hidden="true" />
      </BaseIconButton>
      <AppLogo />
    </header>

    <div class="filter-panel_body">
      <div class="filter-panel_title">
        <h2>Filters</h2>
        <BaseButton
          variant="ghost"
          size="sm"
          aria-label="Filters wissen"
          :disabled="activeCount === 0"
          @click="filterStore.reset"
        >
          <RotateCcw aria-hidden="true" />
          Wissen
        </BaseButton>
      </div>

      <VisuallyHidden as="p" role="status">{{ status }}</VisuallyHidden>

      <AccordionRoot
        v-model="openGroups"
        type="multiple"
        class="filter-panel_groups"
        :unmount-on-hide="false"
      >
        <FilterGroup value="period" title="Periode" :fieldset="false" :active="active.period">
          <PeriodPicker
            v-model:period="filters.period"
            v-model:year="filters.year"
            v-model:from="filters.from"
            v-model:to="filters.to"
          />
        </FilterGroup>

        <FilterGroup value="location" title="Locatie" :fieldset="false" :active="active.location">
          <FilterCheckboxGroup
            v-model="filters.regions"
            legend="Gewest"
            :options="REGION_OPTIONS"
          />
          <FilterField label="Provincie">
            <BaseSelect v-model="filters.province" :options="provinceOptions" />
          </FilterField>
          <FilterField label="Gemeente">
            <BaseCombobox
              v-model="filters.municipality"
              :options="municipalityOptions"
              empty="Geen gemeente gevonden"
            />
          </FilterField>
        </FilterGroup>

        <FilterGroup value="cause" title="Oorzaak" :fieldset="false" :active="active.cause">
          <FilterField label="Oorzaak" hide-label>
            <BaseSelect v-model="filters.cause" :options="causeOptions" />
          </FilterField>
        </FilterGroup>

        <FilterGroup
          value="vegetation"
          title="Vegetatie"
          :fieldset="false"
          :active="active.vegetation"
        >
          <FilterField label="Vegetatie" hide-label>
            <BaseSelect v-model="filters.vegetation" :options="vegetationOptions" />
          </FilterField>
        </FilterGroup>

        <FilterGroup value="area" title="Oppervlakte" :fieldset="false" :active="active.area">
          <AreaRange v-model:min="filters.minArea" v-model:max="filters.maxArea" />
        </FilterGroup>

      </AccordionRoot>

      <!-- De query die de backend voor deze filters maakte. Verander een filter en de query verandert mee. -->
      <details v-if="sparql" class="filter-panel_sparql">
        <summary>Toon SPARQL</summary>
        <pre><code>{{ sparql }}</code></pre>
      </details>

      <RouterLink to="/feeds" class="filter-panel_feeds">
        <Rss aria-hidden="true" />
        Volg nieuwe branden met RSS
      </RouterLink>
    </div>

    <FireList v-model:sort="filters.sort" :fires="fires" />
  </aside>
</template>

<style scoped lang="scss">
.filter-panel {
  position: absolute;
  inset: 0;
  z-index: $z-map-panel;
  display: flex;
  flex-direction: column;
  background-color: $color-white;
  transition:
    transform $transition-base,
    margin-left $transition-base,
    visibility 0s;

  @include respond-to('md') {
    position: relative;
    inset: auto;
    flex-shrink: 0;
    width: $panel-width;
    box-shadow: $shadow-md;
  }

  &--closed {
    visibility: hidden;
    transform: translateX(-100%);
    transition:
      transform $transition-base,
      margin-left $transition-base,
      visibility 0s $transition-base;

    @include respond-to('md') {
      margin-left: -$panel-width;
      transform: none;
    }
  }

  &_head {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: space-between;
    gap: spacing(2);
    padding: spacing(2) spacing(3);
    border-bottom: 0.0625rem solid $color-border;
  }

  &_close {
    border-color: transparent;
  }

  &_body {
    flex: 1;
    min-height: 0;
    padding: spacing(4);
    overflow-y: auto;
  }

  &_title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: spacing(2);
    margin-bottom: spacing(2);

    svg {
      width: 1rem;
      height: 1rem;
    }
  }

  &_sparql {
    margin-top: spacing(4);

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

  &_feeds {
    display: inline-flex;
    gap: spacing(2);
    align-items: center;
    margin-top: spacing(4);
    font-weight: 600;

    svg {
      width: 1.125rem;
      height: 1.125rem;
    }
  }

  &_hint {
    color: $color-text-muted;
    @include text-style('small');
  }
}
</style>
