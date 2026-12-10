<script setup lang="ts">
import { ArrowLeft, ExternalLink } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { storeToRefs } from 'pinia'
import { Separator, VisuallyHidden } from 'reka-ui'
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import StatusBadge from '@/components/atoms/StatusBadge.vue'
import CoordinateBox from '@/components/molecules/CoordinateBox.vue'
import DetailCard from '@/components/molecules/DetailCard.vue'
import FactList from '@/components/molecules/FactList.vue'
import FireAreaComparison from '@/components/organisms/FireAreaComparison.vue'
import FireDetailMap from '@/components/organisms/FireDetailMap.vue'
import FireMonthChart from '@/components/organisms/FireMonthChart.vue'
import NotFoundPage from '@/pages/NotFoundPage.vue'
import {
  CERTAINTY_OPTIONS,
  PERIMETER_SOURCE_OPTIONS,
  QA_OPTIONS,
  REGION_OPTIONS,
  STATUS_OPTIONS,
} from '@/constants/filters'
import {
  daysSince,
  isWebLink,
  localLabel,
  optionLabel,
  perimeterLengthKm,
  UNKNOWN,
  yesNoLabel,
} from '@/helpers/fireDetail'
import { formatArea, formatDate } from '@/helpers/format'
import { fetchFireCases, fireListItems } from '@/lib/fireCases'
import { fetchFireDetail } from '@/lib/fireDetail'
import { useLocaleStore } from '@/stores/locale'
import type { FireCharacteristic, Labels } from '@/types/fireDetail'

const route = useRoute()
const { locale } = storeToRefs(useLocaleStore())
const number = new Intl.NumberFormat('nl-BE', { maximumFractionDigits: 1 })

const id = computed(() => Number(route.params.id))

const { data: fire, status } = useQuery({
  key: () => ['fire-detail', id.value],
  query: () => fetchFireDetail(id.value),
})

const { data: collection } = useQuery({
  key: () => ['fire-cases', ''],
  query: () => fetchFireCases(),
})

const fires = computed(() => (collection.value ? fireListItems(collection.value, 'area_ha') : []))

watch(fire, (current) => {
  if (current) document.title = `Brand ${current.case_code} | WildFireViewer`
})

function label(item: Labels): string {
  return localLabel(item, locale.value)
}

function dateTime(iso: string | null | undefined, withTime = true): string {
  if (!iso) return UNKNOWN

  const date = new Date(iso)

  return withTime
    ? `${formatDate(iso)} om ${date.toLocaleTimeString('nl-BE', { hour: '2-digit', minute: '2-digit' })}`
    : formatDate(iso)
}

const statusLabel = computed(() => optionLabel(STATUS_OPTIONS, fire.value?.status))
const regionLabel = computed(() => optionLabel(REGION_OPTIONS, fire.value?.municipality.region))

const place = computed(() => {
  const municipality = fire.value?.municipality

  if (!municipality) return ''

  const area = [municipality.name, municipality.province?.name].filter(Boolean).join(', ')

  return `${area} · ${regionLabel.value}`
})

const currentPerimeter = computed(() =>
  fire.value?.perimeters?.find((perimeter) => perimeter.is_current),
)

const area = computed<number | null>(() => {
  const fromPerimeter = currentPerimeter.value?.area_ha
  const fromMap = fires.value.find((item) => item.id === fire.value?.id)?.area_ha

  if (fromPerimeter) return Number(fromPerimeter)

  return fromMap ?? null
})

const stats = computed(() => {
  const current = fire.value

  if (!current) return []

  return [
    ['Oppervlakte', area.value === null ? UNKNOWN : formatArea(area.value)],
    ['Gevonden op', formatDate(current.detected_at)],
    ['Dagen geleden', String(daysSince(current.detected_at))],
    ['Infrastructuurschade', yesNoLabel(current.assessment?.infrastructure_damage)],
  ]
})

const locationFacts = computed<[string, string][]>(() => {
  const current = fire.value

  if (!current) return []

  const { municipality } = current
  const facts: [string, string][] = [
    ['Gemeente', municipality.name],
    ['Provincie', municipality.province?.name ?? UNKNOWN],
    ['Gewest', regionLabel.value],
    ['Hulpverleningszone', municipality.emergency_zone?.name ?? UNKNOWN],
  ]

  if (municipality.nis_code) facts.push(['NIS-code', municipality.nis_code])
  if (current.country) facts.push(['Land', current.country === 'BE' ? 'België' : current.country])

  if (current.location) {
    facts.push(
      ['Controle van de locatie', optionLabel(QA_OPTIONS, current.location.location_qa_status)],
      [
        'Zekerheid ontstekingspunt',
        optionLabel(CERTAINTY_OPTIONS, current.location.ignition_certainty),
      ],
    )
  }

  return facts
})

const fireFacts = computed<[string, string][]>(() => {
  const current = fire.value

  if (!current) return []

  const assessment = current.assessment
  const perimeter = currentPerimeter.value
  const facts: [string, string][] = [
    ['Gevonden', dateTime(current.detected_at)],
    ['Jaar', String(current.year)],
    ['Status', statusLabel.value],
    ['Beheerbrand', current.is_management_fire ? 'Ja' : 'Nee'],
    ['Begin', dateTime(assessment?.started_at, assessment?.start_time_known ?? false)],
    ['Einde', dateTime(assessment?.ended_at, assessment?.end_time_known ?? false)],
  ]

  if (current.perimeters) {
    facts.push(['Perimeter', perimeter ? 'Ingetekend' : 'Nog niet ingetekend'])
  }

  if (perimeter?.area_ha) {
    facts.push(['Oppervlakte (uit perimeter)', formatArea(Number(perimeter.area_ha))])
  } else if (area.value !== null) {
    facts.push(['Oppervlakte', formatArea(area.value)])
  }

  if (perimeter?.perimeter) {
    facts.push(['Omtrek', `${number.format(perimeterLengthKm(perimeter.perimeter))} km`])
  }

  facts.push(
    ['Schade aan infrastructuur', yesNoLabel(assessment?.infrastructure_damage)],
    [
      'Hoogste schroeiplek',
      assessment?.scorch_height_m
        ? `${number.format(Number(assessment.scorch_height_m))} m`
        : UNKNOWN,
    ],
    ['Kenmerken beoordeeld', assessment?.characteristics_status === 'assessed' ? 'Ja' : 'Nog niet'],
    ['Geregistreerd op', dateTime(assessment?.registered_on, false)],
  )

  return facts
})

const causeFacts = computed<[string, string][]>(() => {
  const assessment = fire.value?.assessment
  const cause = assessment?.cause

  return [
    ['Oorzaak', cause ? label(cause) : UNKNOWN],
    ['Code', cause?.code ?? UNKNOWN],
    ['Hoofdgroep', cause?.parent ? label(cause.parent) : UNKNOWN],
    ['Zekerheid', optionLabel(CERTAINTY_OPTIONS, assessment?.cause_certainty)],
  ]
})

const characteristicGroups = computed(() => {
  const groups = new Map<string, FireCharacteristic[]>()

  for (const characteristic of fire.value?.characteristics ?? []) {
    const name = label(characteristic.category)
    groups.set(name, [...(groups.get(name) ?? []), characteristic])
  }

  return [...groups.entries()]
})

const registrars = computed<[string, string][]>(() =>
  [...(fire.value?.assessment?.registrars ?? [])]
    .sort((a, b) => a.position - b.position)
    .map((registrar, index) => [
      index === 0 ? 'Hoofdregistrator' : `Registrator ${index + 1}`,
      registrar.name,
    ]),
)
</script>

<template>
  <div v-if="status === 'pending'" class="container page fire-page" role="status">
    <VisuallyHidden>De brand wordt geladen…</VisuallyHidden>
    <div class="fire-page_loading" aria-hidden="true">
      <BaseSkeleton width="8rem" />
      <BaseSkeleton width="14rem" class="fire-page_skeleton-title" />
      <BaseSkeleton width="18rem" />
      <div class="fire-page_stats">
        <div v-for="index in 4" :key="index" class="fire-page_stat">
          <BaseSkeleton width="5rem" />
          <BaseSkeleton width="7rem" />
        </div>
      </div>
    </div>
  </div>

  <section v-else-if="status === 'error'" class="container page" role="alert">
    <h1>Er ging iets mis</h1>
    <p class="page_intro">De brand kon niet geladen worden. Probeer het later opnieuw.</p>
    <BaseButton to="/" class="fire-page_retry">Terug naar de kaart</BaseButton>
  </section>

  <NotFoundPage v-else-if="!fire" />

  <article v-else class="container page fire-page">
    <RouterLink to="/" class="fire-page_back">
      <ArrowLeft aria-hidden="true" />
      Terug naar de kaart
    </RouterLink>

    <header class="fire-page_head">
      <h1 class="fire-page_title">{{ fire.case_code }}</h1>
      <p class="fire-page_place">{{ place }}</p>
      <div class="fire-page_badges">
        <StatusBadge :status="fire.status" />
        <span v-if="fire.is_management_fire" class="fire-page_chip">Beheerbrand</span>
      </div>
    </header>

    <dl class="fire-page_stats">
      <div v-for="[term, value] in stats" :key="term" class="fire-page_stat">
        <dt>{{ term }}</dt>
        <dd>{{ value }}</dd>
      </div>
    </dl>

    <div class="fire-page_grid">
      <div class="fire-page_column">
        <DetailCard title="Locatie" :style="{ order: 1 }">
          <FactList :items="locationFacts" />

          <template v-if="fire.location">
            <CoordinateBox
              label="GPS-coördinaten (WGS84)"
              :coordinates="fire.location.exact_location.coordinates"
            />
            <CoordinateBox
              v-if="fire.location.ignition_point"
              label="Ontstekingspunt"
              :coordinates="fire.location.ignition_point.coordinates"
            />
            <p v-else class="fire-page_note">Het ontstekingspunt is niet gekend.</p>
          </template>

          <p v-else class="fire-page_note">Van deze brand is geen locatie gekend.</p>
        </DetailCard>

        <DetailCard title="Brand" :style="{ order: 4 }">
          <FactList :items="fireFacts" />
        </DetailCard>

        <DetailCard title="Oorzaak" :style="{ order: 5 }">
          <FactList :items="causeFacts" />
        </DetailCard>

        <DetailCard title="Kenmerken" :style="{ order: 6 }">
          <p v-if="characteristicGroups.length === 0" class="fire-page_note">
            Er zijn nog geen kenmerken van deze brand.
          </p>
          <dl v-else class="fire-page_groups">
            <div v-for="[category, items] in characteristicGroups" :key="category">
              <dt>{{ category }}</dt>
              <dd>
                <ul class="fire-page_chips">
                  <li v-for="item in items" :key="item.id" class="fire-page_chip">
                    {{ label(item) }}
                  </li>
                </ul>
              </dd>
            </div>
          </dl>
        </DetailCard>

        <DetailCard
          v-if="fire.assessment && (fire.assessment.observations || registrars.length)"
          title="Opmerkingen en registratie"
          :style="{ order: 7 }"
        >
          <p v-if="fire.assessment.observations" class="fire-page_text">
            {{ fire.assessment.observations }}
          </p>
          <Separator
            v-if="fire.assessment.observations && registrars.length"
            class="fire-page_separator"
          />
          <FactList v-if="registrars.length" :items="registrars" />
        </DetailCard>

        <DetailCard v-if="fire.perimeters" title="Perimeters" :style="{ order: 8 }">
          <p v-if="fire.perimeters.length === 0" class="fire-page_note">
            Er is nog geen perimeter ingetekend.
          </p>
          <div v-else class="fire-page_table" tabindex="0" role="region" aria-label="Perimeters">
            <table>
              <thead>
                <tr>
                  <th scope="col">Bron</th>
                  <th scope="col" class="is-number">Oppervlakte</th>
                  <th scope="col">Controle</th>
                  <th scope="col">Toegevoegd</th>
                  <th scope="col">Huidige</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="perimeter in fire.perimeters"
                  :key="perimeter.id"
                  :class="{ 'is-current': perimeter.is_current }"
                >
                  <td>
                    {{ optionLabel(PERIMETER_SOURCE_OPTIONS, perimeter.source) }}
                    <span v-if="perimeter.is_too_small" class="fire-page_flag">te klein</span>
                  </td>
                  <td class="is-number">
                    {{ perimeter.area_ha ? formatArea(Number(perimeter.area_ha)) : UNKNOWN }}
                  </td>
                  <td>{{ optionLabel(QA_OPTIONS, perimeter.qa_status) }}</td>
                  <td>{{ formatDate(perimeter.created_at) }}</td>
                  <td>{{ perimeter.is_current ? 'Ja' : 'Nee' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </DetailCard>

        <DetailCard title="Bronnen en artikels" :style="{ order: 9 }">
          <p v-if="fire.sources.length === 0" class="fire-page_note">
            Er zijn nog geen bronnen of artikels bij deze brand.
          </p>
          <ul v-else class="fire-page_sources">
            <li v-for="source in fire.sources" :key="source.id" class="fire-page_source">
              <span class="fire-page_source-type">
                {{ source.source_type ? label(source.source_type) : 'Bron' }}
                <template v-if="source.published_on">
                  · {{ formatDate(source.published_on) }}
                </template>
              </span>
              <a
                v-if="isWebLink(source.url)"
                :href="source.url"
                target="_blank"
                rel="noopener noreferrer"
                class="fire-page_source-link"
              >
                {{ source.title ?? 'Bekijk de bron' }}
                <ExternalLink aria-hidden="true" />
                <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
              </a>
              <span v-else-if="source.title" class="fire-page_source-title">
                {{ source.title }}
              </span>
            </li>
          </ul>
        </DetailCard>
      </div>

      <div class="fire-page_column">
        <DetailCard
          title="Op de kaart"
          :style="{ order: 2 }"
          :description="
            fire.public_area
              ? 'De brand ligt ergens in de gestippelde zone, niet noodzakelijk in het midden.'
              : undefined
          "
        >
          <FireDetailMap :fire="fire" />
        </DetailCard>


        <FireAreaComparison :fire-id="fire.id" :area="area" :fires="fires" :style="{ order: 11 }" />

        <FireMonthChart
          v-if="fire.municipality.province"
          :province-id="fire.municipality.province.id"
          :province-name="fire.municipality.province.name"
          :year="fire.year"
          :detected-at="fire.detected_at"
          :style="{ order: 12 }"
        />
      </div>
    </div>
  </article>
</template>

<style scoped lang="scss">
.fire-page {
  display: flex;
  flex-direction: column;
  gap: spacing(6);

  &_back {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: spacing(2);
    min-height: 2.75rem;
    color: $color-text;
    text-decoration: none;
    @include text-style('small');
    font-weight: $font-weight-bold;

    svg {
      width: 1.125rem;
      height: 1.125rem;
    }

    &:hover {
      color: $color-primary-dark;
      text-decoration: underline;
    }
  }

  &_head {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: spacing(2);
    margin-top: spacing(-4);
  }

  &_title {
    overflow-wrap: anywhere;
  }

  &_place {
    color: $color-text-muted;
  }

  &_badges {
    display: flex;
    flex-wrap: wrap;
    gap: spacing(2);
  }


  &_stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: spacing(3);
    margin: 0;

    @include respond-to('md') {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
  }

  &_stat {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    padding: spacing(4);
    background-color: $color-white;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;

    dt {
      color: $color-text-muted;
      font-size: 0.75rem;
      font-weight: $font-weight-bold;
    }

    dd {
      margin: 0;
      font-size: 1.25rem;
      font-weight: $font-weight-bold;
      overflow-wrap: anywhere;
    }
  }

  &_grid {
    display: flex;
    flex-direction: column;
    gap: spacing(4);

    @include respond-to('lg') {
      display: grid;
      grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
      align-items: start;
    }
  }

  &_column {
    display: contents;

    @include respond-to('lg') {
      display: flex;
      flex-direction: column;
      gap: spacing(4);
      min-width: 0;
    }
  }

  &_note {
    color: $color-text-muted;
    @include text-style('small');
  }


  &_groups {
    display: flex;
    flex-direction: column;
    gap: spacing(3);
    margin: 0;

    dt {
      margin-bottom: spacing(1);
      color: $color-text-muted;
      @include text-style('small');
    }

    dd {
      margin: 0;
    }
  }

  &_chips {
    display: flex;
    flex-wrap: wrap;
    gap: spacing(2);
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &_chip {
    display: inline-flex;
    align-items: center;
    padding: spacing(1) spacing(3);
    background-color: $color-surface;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-pill;
    @include text-style('small');
    font-weight: $font-weight-medium;
  }

  &_text {
    white-space: pre-line;
    @include text-style('small');
  }

  &_separator {
    height: 0.0625rem;
    background-color: $color-border;
  }

  &_table {
    overflow-x: auto;

    &:focus-visible {
      @include focus-ring;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      @include text-style('small');
    }

    th,
    td {
      padding: spacing(2);
      text-align: left;
      white-space: nowrap;
      border-bottom: 0.0625rem solid $color-border;
    }

    th {
      color: $color-text-muted;
      font-weight: $font-weight-bold;
    }

    .is-number {
      text-align: right;
    }

    .is-current td {
      font-weight: $font-weight-bold;
    }
  }

  &_flag {
    margin-left: spacing(1);
    padding: 0 spacing(2);
    color: $color-warning;
    font-size: 0.75rem;
    border: 0.0625rem solid currentcolor;
    border-radius: $radius-pill;
  }

  &_sources {
    display: flex;
    flex-direction: column;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &_source {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    padding-block: spacing(3);

    & + & {
      border-top: 0.0625rem solid $color-border;
    }
  }

  &_source-type {
    color: $color-text-muted;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
  }

  &_source-link {
    display: inline-flex;
    align-items: center;
    gap: spacing(1);
    color: $color-primary-dark;
    font-weight: $font-weight-bold;

    svg {
      flex-shrink: 0;
      width: 1rem;
      height: 1rem;
    }
  }

  &_source-title {
    font-weight: $font-weight-bold;
  }

  &_loading {
    display: flex;
    flex-direction: column;
    gap: spacing(3);
  }

  &_skeleton-title {
    height: 2rem;
  }

  &_retry {
    margin-top: spacing(6);
  }
}
</style>
