<script setup lang="ts">
import { useQuery } from '@pinia/colada'
import { VisuallyHidden } from 'reka-ui'
import { computed } from 'vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import BarChart from '@/components/molecules/BarChart.vue'
import DetailCard from '@/components/molecules/DetailCard.vue'
import { monthBars } from '@/helpers/charts'
import { fetchFireCases, fireListItems } from '@/lib/fireCases'

const props = defineProps<{
  provinceId: string
  provinceName: string
  year: number
  detectedAt: string
}>()

const query = computed(() => `?year=${props.year}&province=${props.provinceId}`)
const detected = computed(() => new Date(props.detectedAt))

const { data, status } = useQuery({
  key: () => ['fire-cases', query.value],
  query: () => fetchFireCases(query.value),
})

const bars = computed(() =>
  monthBars(
    data.value ? fireListItems(data.value, 'detected_at') : [],
    new Date(props.year, 0, 1),
    12,
    detected.value,
  ),
)

const summary = computed(() => {
  const current = bars.value.find((bar) => bar.current)

  return `In ${current?.name} waren er ${current?.value ?? 0} branden in ${props.provinceName}, deze brand meegeteld.`
})
</script>

<template>
  <DetailCard
    :title="`Branden per maand in ${provinceName}`"
    :description="`Alle branden van ${year} in de databank. De maand van deze brand is uitgelicht.`"
  >
    <div v-if="status === 'pending'" class="months_loading" role="status">
      <VisuallyHidden>Grafiek laden…</VisuallyHidden>
      <BaseSkeleton v-for="index in 12" :key="index" :width="'1rem'" class="months_skeleton" />
    </div>

    <p v-else-if="status === 'error'" class="months_note" role="alert">
      De grafiek kon niet geladen worden.
    </p>

    <BarChart
      v-else
      :bars="bars"
      :summary="summary"
      :caption="`Branden per maand in ${provinceName} in ${year}`"
      column="Maand"
      unit="branden"
      current-note="maand van deze brand"
    />
  </DetailCard>
</template>

<style scoped lang="scss">
.months {
  &_note {
    color: $color-text-muted;
    @include text-style('small');
  }

  &_loading {
    display: flex;
    align-items: flex-end;
    justify-content: space-around;
    height: 11.25rem;
  }

  &_skeleton {
    height: 40%;

    &:nth-child(3n) {
      height: 70%;
    }

    &:nth-child(4n + 1) {
      height: 20%;
    }
  }
}
</style>
