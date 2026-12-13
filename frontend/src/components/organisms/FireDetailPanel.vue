<script setup lang="ts">
import { ArrowRight, LocateFixed, X } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { storeToRefs } from 'pinia'
import { DialogContent, DialogDescription, DialogRoot, DialogTitle, VisuallyHidden } from 'reka-ui'
import { computed, ref, useTemplateRef, watch } from 'vue'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseIconButton from '@/components/atoms/BaseIconButton.vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import StatusBadge from '@/components/atoms/StatusBadge.vue'
import { REGION_OPTIONS } from '@/constants/filters'
import { caseCode } from '@/helpers/caseCode'
import { formatArea, formatDate } from '@/helpers/format'
import { fetchFireDetail } from '@/lib/fireDetail'
import { useLocaleStore } from '@/stores/locale'
import type { SelectOption } from '@/types/filters'
import type { FireDetail, Labels } from '@/types/fireDetail'
import type { FireListItem } from '@/types/fires'

const UNKNOWN = 'Onbekend'
const LOADING: [string, string][] = [
  ['Gewest', '5rem'],
  ['Vegetatie', '6rem'],
  ['Geblust op', '7rem'],
  ['Oorzaak', '8rem'],
]

const props = defineProps<{
  fire: FireListItem | null
}>()

const emit = defineEmits<{
  close: []
  zoom: [id: number]
}>()

const { locale } = storeToRefs(useLocaleStore())
const shown = ref<FireListItem | null>(props.fire)
const id = computed(() => shown.value?.id ?? 0)

watch(
  () => props.fire,
  (fire) => {
    if (fire) shown.value = fire
  },
)

const { data: detail, status } = useQuery({
  key: () => ['fire-detail', id.value],
  query: () => fetchFireDetail(id.value),
  enabled: () => shown.value !== null,
})

function label(item: Labels): string {
  return item[`label_${locale.value}`]
}

function optionLabel<T extends string>(options: SelectOption<T>[], value?: T | null): string {
  return options.find((option) => option.value === value)?.label ?? UNKNOWN
}

function causeLabel(fire: FireDetail): string {
  const cause = fire.cause

  if (!cause) return UNKNOWN

  return cause.parent
    ? `${label(cause)} (${label(cause.parent).toLocaleLowerCase('nl-BE')})`
    : label(cause)
}

const place = computed(() =>
  [shown.value?.municipality.name, detail.value?.municipality.province?.name]
    .filter(Boolean)
    .join(', '),
)

const loading = computed(() => status.value === 'pending')

const facts = computed<[string, string][]>(() => {
  const fire = shown.value
  const info = detail.value

  if (!fire) return []

  const known: [string, string][] = [
    ['Gevonden op', formatDate(fire.detected_at)],
    ['Oppervlakte', fire.area_ha === null ? UNKNOWN : formatArea(fire.area_ha)],
  ]

  if (!info) return known

  return [
    ...known,
    ['Gewest', optionLabel(REGION_OPTIONS, info.municipality.region)],
    ['Vegetatie', info.vegetation?.name ?? UNKNOWN],
    ['Geblust op', info.ended_at ? formatDate(info.ended_at) : UNKNOWN],
    ['Oorzaak', causeLabel(info)],
  ]
})

function changeOpen(open: boolean): void {
  if (!open) emit('close')
}

const title = useTemplateRef<InstanceType<typeof DialogTitle>>('title')

function focus(): void {
  const element: unknown = title.value?.$el

  if (element instanceof HTMLElement) element.focus({ preventScroll: true })
}

defineExpose({ focus })
</script>

<template>
  <DialogRoot :open="fire !== null" :modal="false" @update:open="changeOpen">
    <DialogContent class="fire-panel" @open-auto-focus.prevent @interact-outside.prevent>
      <template v-if="shown">
        <header class="fire-panel_head">
          <p class="fire-panel_eyebrow" aria-hidden="true">Brand</p>
          <BaseIconButton
            class="fire-panel_close"
            label="Detailpaneel sluiten"
            @click="emit('close')"
          >
            <X aria-hidden="true" />
          </BaseIconButton>
        </header>

        <div class="fire-panel_body">
          <div class="fire-panel_intro">
            <DialogTitle ref="title" as="h2" class="fire-panel_title" tabindex="-1">
              <VisuallyHidden>Brand </VisuallyHidden>{{ shown.case_code }}
            </DialogTitle>
            <DialogDescription class="fire-panel_place">
              {{ place }}<template v-if="loading">, <BaseSkeleton width="7rem" /></template>
            </DialogDescription>
            <StatusBadge :status="shown.status" />
          </div>

          <dl class="fire-panel_facts">
            <div v-for="[term, value] in facts" :key="term" class="fire-panel_fact">
              <dt>{{ term }}</dt>
              <dd>{{ value }}</dd>
            </div>
            <template v-if="loading">
              <div v-for="[term, width] in LOADING" :key="term" class="fire-panel_fact">
                <dt>{{ term }}</dt>
                <dd><BaseSkeleton :width="width" /></dd>
              </div>
            </template>
          </dl>

          <VisuallyHidden v-if="loading" as="p" role="status">Meer gegevens laden…</VisuallyHidden>
          <p v-else-if="status === 'error'" class="fire-panel_note" role="alert">
            De andere gegevens konden niet geladen worden.
          </p>

          <div class="fire-panel_actions">
            <BaseButton
              :to="{ name: 'fire-detail', params: { code: caseCode(shown.id) } }"
              size="lg"
            >
              Bekijk details
              <ArrowRight aria-hidden="true" />
            </BaseButton>
            <BaseButton variant="secondary" size="lg" @click="emit('zoom', shown.id)">
              <LocateFixed aria-hidden="true" />
              Zoom naar brand
            </BaseButton>
          </div>
        </div>
      </template>
    </DialogContent>
  </DialogRoot>
</template>

<style scoped lang="scss">
.fire-panel {
  position: absolute;
  inset: 0;
  z-index: $z-map-panel;
  display: flex;
  flex-direction: column;
  background-color: $color-white;

  @include respond-to('md') {
    position: relative;
    inset: auto;
    flex-shrink: 0;
    width: $panel-width;
    box-shadow: $shadow-md;
  }

  @include motion-safe {
    animation: slide-in $transition-base;

    &[data-state='closed'] {
      animation: slide-out $transition-base forwards;
    }

    @include respond-to('md') {
      animation-name: grow-in;

      &[data-state='closed'] {
        animation-name: grow-out;
      }
    }
  }

  &_head {
    display: flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: space-between;
    gap: spacing(2);
    padding: spacing(2) spacing(3) spacing(2) spacing(4);
    border-bottom: 0.0625rem solid $color-border;

    @include respond-to('md') {
      min-height: calc(3.5rem + #{spacing(4)} + 0.0625rem);
    }
  }

  &_eyebrow {
    color: $color-primary-dark;
    font-weight: $font-weight-bold;
    @include text-style('small');
  }

  &_close {
    border-color: transparent;
  }

  &_body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: spacing(5);
    min-height: 0;
    padding: spacing(5) spacing(4);
    overflow-y: auto;
  }

  &_intro {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: spacing(2);
  }

  &_title {
    @include text-style('h2');
    overflow-wrap: anywhere;

    &:focus-visible {
      @include focus-ring;
    }

    &:focus:not(:focus-visible) {
      outline: none;
    }
  }

  &_place {
    color: $color-text-muted;
  }

  &_facts {
    margin: 0;
    overflow: hidden;
    background-color: $color-surface;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;
  }

  &_fact {
    display: grid;
    grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);
    gap: spacing(3);
    padding: spacing(3) spacing(3);
    @include text-style('small');

    & + & {
      border-top: 0.0625rem solid $color-border;
    }

    dt {
      color: $color-text-muted;
    }

    dd {
      margin: 0;
      font-weight: $font-weight-bold;
      overflow-wrap: anywhere;
    }
  }

  &_note {
    color: $color-text-muted;
    @include text-style('small');
  }

  &_actions {
    display: flex;
    flex-direction: column;
    gap: spacing(3);

    svg {
      width: 1.25rem;
      height: 1.25rem;
    }
  }
}

@keyframes slide-in {
  from {
    transform: translateX(100%);
  }
}

@keyframes slide-out {
  to {
    transform: translateX(100%);
  }
}

@keyframes grow-in {
  from {
    margin-right: -$panel-width;
  }
}

@keyframes grow-out {
  to {
    margin-right: -$panel-width;
  }
}
</style>
