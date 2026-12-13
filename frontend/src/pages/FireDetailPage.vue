<script setup lang="ts">
import { ArrowLeft, ExternalLink } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { storeToRefs } from 'pinia'
import { VisuallyHidden } from 'reka-ui'
import { computed, ref, shallowRef, watch } from 'vue'
import { useRoute } from 'vue-router'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import StatusBadge from '@/components/atoms/StatusBadge.vue'
import CoordinateBox from '@/components/molecules/CoordinateBox.vue'
import DetailCard from '@/components/molecules/DetailCard.vue'
import FactList from '@/components/molecules/FactList.vue'
import FireAreaComparison from '@/components/organisms/FireAreaComparison.vue'
import FireDetailMap from '@/components/organisms/FireDetailMap.vue'
import FireGraph from '@/components/organisms/FireGraph.vue'
import FireWikidata from '@/components/organisms/FireWikidata.vue'
import FireMonthChart from '@/components/organisms/FireMonthChart.vue'
import NotFoundPage from '@/pages/NotFoundPage.vue'
import { REGION_OPTIONS, STATUS_OPTIONS } from '@/constants/filters'
import { useFeedLinks } from '@/composables/useFeedLinks'
import { caseNumber } from '@/helpers/caseCode'
import { daysSince, isWebLink, localLabel, optionLabel, UNKNOWN } from '@/helpers/fireDetail'
import { formatArea, formatDate } from '@/helpers/format'
import { fetchFireCases, fireListItems } from '@/lib/fireCases'
import { fetchFireDetail } from '@/lib/fireDetail'
import { fetchFireRoute, formatDistance, formatDuration, type RouteCandidate } from '@/lib/route'
import { useLocaleStore } from '@/stores/locale'
import type { FireMention, Labels } from '@/types/fireDetail'

// De formaten waarin het adres van de brand ook data geeft.
const RDF_FORMATS = [
  { label: 'Turtle', type: 'text/turtle' },
  { label: 'JSON-LD', type: 'application/ld+json' },
] as const

type RdfFormat = (typeof RDF_FORMATS)[number]

const route = useRoute()
const { locale } = storeToRefs(useLocaleStore())

// In de URL staat de code (WF000042), de API werkt met het nummer (42).
const id = computed(() => caseNumber(String(route.params.code)))

const { data: fire, status } = useQuery({
  key: () => ['fire-detail', id.value],
  query: () => fetchFireDetail(id.value),
})

const { data: collection } = useQuery({
  key: () => ['fire-cases', ''],
  query: () => fetchFireCases(),
})

// De snelste brandweerpost (OSRM). Laadt los van de brand zelf: de kaart wacht er niet op.
const { data: fireRoute, status: routeStatus } = useQuery({
  key: () => ['fire-route', id.value],
  query: () => fetchFireRoute(id.value),
})

// "Brandweerpost Lommel: 19 min (16,2 km)", of zonder afstand als OSRM geen weg vond.
function candidateText(candidate: RouteCandidate): string {
  const distance = candidate.distance === null ? '' : ` (${formatDistance(candidate.distance)})`

  return `${candidate.name}: ${formatDuration(candidate.duration)}${distance}`
}

const fires = computed(() => (collection.value ? fireListItems(collection.value, 'area_ha') : []))

watch(fire, (current) => {
  if (current) document.title = `${current.name} | Wildfire Cases Linked`
})

// De feeds van de gemeente en de provincie van deze brand als <link rel="alternate"> in de head.
useFeedLinks(() => fire.value?.feeds ?? [])

function label(item: Labels): string {
  return localLabel(item, locale.value)
}

function dateTime(iso: string | null): string {
  if (!iso) return UNKNOWN

  const time = new Date(iso).toLocaleTimeString('nl-BE', { hour: '2-digit', minute: '2-digit' })

  return `${formatDate(iso)} om ${time}`
}

const statusLabel = computed(() => optionLabel(STATUS_OPTIONS, fire.value?.status))
const regionLabel = computed(() => optionLabel(REGION_OPTIONS, fire.value?.municipality.region))

const place = computed(() => {
  const municipality = fire.value?.municipality

  if (!municipality) return ''

  const area = [municipality.name, municipality.province?.name].filter(Boolean).join(', ')

  return `${area} · ${regionLabel.value}`
})

const area = computed<number | null>(() => {
  const value = fire.value?.area_ha

  return value ? Number(value) : null
})

const areaLabel = computed(() => (area.value === null ? UNKNOWN : formatArea(area.value)))
const vegetation = computed(() => fire.value?.vegetation?.name ?? UNKNOWN)

const stats = computed(() => {
  const current = fire.value

  if (!current) return []

  return [
    ['Oppervlakte', areaLabel.value],
    ['Gevonden op', formatDate(current.detected_at)],
    ['Dagen geleden', String(daysSince(current.detected_at))],
    ['Vegetatie', vegetation.value],
  ]
})

const locationFacts = computed<[string, string][]>(() => {
  const municipality = fire.value?.municipality

  if (!municipality) return []

  return [
    ['Gemeente', municipality.name],
    ['Provincie', municipality.province?.name ?? UNKNOWN],
    ['Gewest', regionLabel.value],
  ]
})

const fireFacts = computed<[string, string][]>(() => {
  const current = fire.value

  if (!current) return []

  return [
    ['Gevonden', dateTime(current.detected_at)],
    ['Jaar', String(current.year)],
    ['Status', statusLabel.value],
    ['Einde', dateTime(current.ended_at)],
    ['Oppervlakte', areaLabel.value],
    ['Vegetatie', vegetation.value],
  ]
})

const causeFacts = computed<[string, string][]>(() => {
  const cause = fire.value?.cause

  return [
    ['Oorzaak', cause ? label(cause) : UNKNOWN],
    ['Hoofdgroep', cause?.parent ? label(cause.parent) : UNKNOWN],
  ]
})

// Waar de titel van een vermelding naartoe linkt: het vaste adres van het bericht als de bron er een gaf, anders de bron zelf.
function mentionLink(mention: FireMention): string {
  return isWebLink(mention.permalink) ? mention.permalink : mention.source
}

// De links uit de data (schema:subjectOf). Enkel echte weblinks worden getoond.
const links = computed(() => (fire.value?.links ?? []).filter((link) => isWebLink(link)))

// "https://krant.example/artikel/" wordt "krant.example/artikel".
function linkText(url: string): string {
  return url.replace(/^https?:\/\//i, '').replace(/\/$/, '')
}

// Het adres van deze pagina. Dat is ook het adres waar een programma de data vindt.
const pagePath = computed(() => `/brand/${fire.value?.case_code ?? ''}`)
const pageUrl = computed(() => window.location.origin + pagePath.value)

const rdfFormat = shallowRef<RdfFormat | null>(null)
const rdfText = ref('')
const rdfFailed = ref(false)

// Een klik in de browser vraagt HTML en krijgt dus deze pagina. Daarom halen we de data zelf op,
// met de Accept-header van het gekozen formaat.
async function showRdf(format: RdfFormat): Promise<void> {
  rdfFormat.value = format
  rdfText.value = ''
  rdfFailed.value = false

  try {
    const response = await fetch(pagePath.value, { headers: { Accept: format.type } })

    if (!response.ok) throw new Error('De data kon niet geladen worden.')

    const text = await response.text()

    if (rdfFormat.value === format) rdfText.value = text
  } catch {
    if (rdfFormat.value === format) rdfFailed.value = true
  }
}

// Bij een andere brand hoort de data van de vorige niet meer.
watch(id, () => {
  rdfFormat.value = null
  rdfText.value = ''
  rdfFailed.value = false
})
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
      <h1 class="fire-page_title">{{ fire.name }}</h1>
      <p class="fire-page_code">{{ fire.case_code }}</p>
      <p class="fire-page_place">{{ place }}</p>
      <StatusBadge :status="fire.status" />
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
          <CoordinateBox label="GPS-coördinaten (WGS84)" :coordinates="fire.location.coordinates" />
          <a
            v-if="isWebLink(fire.municipality.wikidata)"
            :href="fire.municipality.wikidata"
            target="_blank"
            rel="noopener noreferrer"
            class="fire-page_link"
          >
            Gemeente op Wikidata
            <ExternalLink aria-hidden="true" />
            <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
          </a>
        </DetailCard>

        <DetailCard title="Brand" :style="{ order: 3 }">
          <FactList :items="fireFacts" />
        </DetailCard>

        <DetailCard title="Oorzaak" :style="{ order: 4 }">
          <FactList :items="causeFacts" />
        </DetailCard>

        <DetailCard title="Vermeldingen" :style="{ order: 5 }">
          <p v-if="fire.mentions.length === 0" class="fire-page_note">
            Nog geen andere sites linken naar deze brand.
          </p>
          <ul v-else class="fire-page_mentions">
            <li v-for="mention in fire.mentions" :key="mention.source" class="fire-page_mention">
              <a
                v-if="isWebLink(mentionLink(mention))"
                :href="mentionLink(mention)"
                target="_blank"
                rel="noopener noreferrer"
                class="fire-page_link"
              >
                {{ mention.title }}
                <ExternalLink aria-hidden="true" />
                <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
              </a>
              <span v-else class="fire-page_mention-title">{{ mention.title }}</span>
              <!-- Gewone tekst tussen {{ }}: Vue toont ze letterlijk, nooit als HTML. -->
              <p v-if="mention.summary" class="fire-page_mention-summary">{{ mention.summary }}</p>
              <p v-if="mention.author" class="fire-page_mention-author">
                <!-- Enkel een foto met een http(s)-adres. referrerpolicy: de site van de foto ziet niet welke pagina je bekijkt. -->
                <img
                  v-if="isWebLink(mention.author.photo)"
                  :src="mention.author.photo"
                  :alt="`Foto van ${mention.author.name}`"
                  width="24"
                  height="24"
                  loading="lazy"
                  decoding="async"
                  referrerpolicy="no-referrer"
                  class="fire-page_mention-photo"
                />
                <span>
                  Door
                  <a
                    v-if="isWebLink(mention.author.url)"
                    :href="mention.author.url"
                    target="_blank"
                    rel="noopener noreferrer"
                  >
                    {{ mention.author.name }}
                    <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
                  </a>
                  <template v-else>{{ mention.author.name }}</template>
                </span>
              </p>
              <span class="fire-page_mention-date">
                <template v-if="mention.published_at">
                  Geschreven op
                  <time :datetime="mention.published_at">{{
                    formatDate(mention.published_at)
                  }}</time>
                  ·
                </template>
                Ontvangen op
                <time :datetime="mention.received_at">{{ formatDate(mention.received_at) }}</time>
              </span>
            </li>
          </ul>
          <p class="fire-page_note">
            Linkt je eigen site naar deze pagina? Stuur dan een Webmention naar
            <code>/api/webmention</code>, met als source je pagina en als target
            <code>{{ pageUrl }}</code>
          </p>
        </DetailCard>

        <DetailCard v-if="links.length > 0" title="Meer over deze brand" :style="{ order: 5 }">
          <ul class="fire-page_mentions">
            <li v-for="link in links" :key="link" class="fire-page_mention">
              <a :href="link" target="_blank" rel="noopener noreferrer" class="fire-page_link">
                {{ linkText(link) }}
                <ExternalLink aria-hidden="true" />
                <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
              </a>
            </li>
          </ul>
          <p class="fire-page_note">
            Pagina's op andere sites over deze brand (<code>schema:subjectOf</code> in de data). Elk
            van die sites kreeg van ons een Webmention, als ze er een adres voor heeft.
          </p>
        </DetailCard>

        <DetailCard title="Als linked data" :style="{ order: 8 }">
          <p class="fire-page_text">
            Deze brand heeft een eigen adres in de data: <code>{{ fire.uri }}</code>
          </p>
          <p class="fire-page_note">
            Het adres van deze pagina geeft ook de data zelf, aan een programma dat erom vraagt met
            de Accept-header, bv. <code>curl -H "Accept: text/turtle" {{ pageUrl }}</code>
          </p>
          <div class="fire-page_formats" role="group" aria-label="Toon de data">
            <BaseButton
              v-for="format in RDF_FORMATS"
              :key="format.type"
              variant="secondary"
              size="sm"
              @click="showRdf(format)"
            >
              {{ format.label }}
            </BaseButton>
          </div>
          <p v-if="rdfFailed" class="fire-page_note" role="alert">
            De data kon niet geladen worden. Probeer het later opnieuw.
          </p>
          <details v-else-if="rdfFormat && rdfText" open class="fire-page_rdf">
            <summary>{{ rdfFormat.label }} van {{ fire.case_code }}</summary>
            <pre tabindex="0"><code>{{ rdfText }}</code></pre>
          </details>
        </DetailCard>
      </div>

      <div class="fire-page_column">
        <DetailCard title="Op de kaart" :style="{ order: 2 }">
          <FireDetailMap :fire="fire" :route="fireRoute" />

          <p v-if="routeStatus === 'error'" class="fire-page_note">
            De route van de brandweer kon niet berekend worden.
          </p>
          <p v-else-if="!fireRoute" class="fire-page_note">
            De route van de brandweer wordt berekend…
          </p>
          <template v-else>
            <p class="fire-page_text fire-page_route">
              <span class="fire-page_route-dot" aria-hidden="true"></span>
              <span>
                Snelste post: <strong>{{ fireRoute.station.name }}</strong
                >, {{ formatDuration(fireRoute.route.duration) }} rijden ({{
                  formatDistance(fireRoute.route.distance)
                }}).
              </span>
            </p>
            <p class="fire-page_note">Route: OSRM, wegen © OpenStreetMap-bijdragers.</p>
            <details class="fire-page_rdf">
              <summary>Vergeleken posten</summary>
              <ol class="fire-page_candidates">
                <li v-for="candidate in fireRoute.candidates" :key="candidate.name">
                  {{ candidateText(candidate) }}
                </li>
              </ol>
              <p class="fire-page_note">
                OSRM berekent de rijtijd met de auto over het wegennet van OpenStreetMap, vanuit
                elke fictieve post naar de brand. De posten staan in <code>data/stations.ttl</code>.
              </p>
            </details>
          </template>
        </DetailCard>

        <FireWikidata
          :fire-id="fire.id"
          :municipality="fire.municipality.name"
          :style="{ order: 2 }"
        />

        <FireAreaComparison :fire-id="fire.id" :area="area" :fires="fires" :style="{ order: 6 }" />

        <FireMonthChart
          v-if="fire.municipality.province"
          :province-id="fire.municipality.province.id"
          :province-name="fire.municipality.province.name"
          :year="fire.year"
          :detected-at="fire.detected_at"
          :style="{ order: 7 }"
        />
      </div>
    </div>

    <FireGraph :fire-id="fire.id" :case-code="fire.case_code" />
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

  &_code {
    font-weight: $font-weight-bold;
  }

  &_place {
    color: $color-text-muted;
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
    overflow-wrap: anywhere;
  }

  &_text {
    @include text-style('small');
    overflow-wrap: anywhere;
  }

  &_route {
    display: flex;
    gap: spacing(2);
    align-items: baseline;
  }

  // Dezelfde kleur als de route en de post op de kaart.
  &_route-dot {
    flex-shrink: 0;
    width: 0.75rem;
    height: 0.75rem;
    background-color: $color-route;
    border: 0.125rem solid $color-white;
    border-radius: 50%;
    box-shadow: 0 0 0 0.0625rem $color-route;
  }

  &_candidates {
    margin: spacing(2) 0;
    padding-left: spacing(5);
    @include text-style('small');
  }

  &_link {
    display: inline-flex;
    align-items: center;
    align-self: flex-start;
    gap: spacing(1);
    color: $color-primary-dark;
    font-weight: $font-weight-bold;
    overflow-wrap: anywhere;

    svg {
      flex-shrink: 0;
      width: 1rem;
      height: 1rem;
    }
  }

  &_mentions {
    display: flex;
    flex-direction: column;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &_mention {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: spacing(1);
    padding-block: spacing(3);

    & + & {
      border-top: 0.0625rem solid $color-border;
    }
  }

  &_mention-title {
    font-weight: $font-weight-bold;
  }

  &_mention-summary {
    @include text-style('small');
    overflow-wrap: anywhere;
  }

  &_mention-author {
    display: flex;
    align-items: center;
    gap: spacing(2);
    @include text-style('small');
    overflow-wrap: anywhere;

    a {
      color: $color-primary-dark;
      font-weight: $font-weight-bold;
    }
  }

  &_mention-photo {
    flex-shrink: 0;
    width: 1.5rem;
    height: 1.5rem;
    object-fit: cover;
    background-color: $color-surface;
    border: 0.0625rem solid $color-border;
    border-radius: 50%;
  }

  &_mention-date {
    color: $color-text-muted;
    font-size: 0.75rem;
    font-weight: $font-weight-bold;
  }

  &_formats {
    display: flex;
    flex-wrap: wrap;
    gap: spacing(2);
  }

  &_rdf {
    min-width: 0;

    summary {
      cursor: pointer;
      font-weight: $font-weight-bold;
    }

    pre {
      max-height: 24rem;
      margin-top: spacing(2);
      padding: spacing(3);
      overflow: auto;
      background-color: $color-surface;
      border: 0.0625rem solid $color-border;
      border-radius: $radius-md;
      @include text-style('small');

      &:focus-visible {
        @include focus-ring;
      }
    }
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
