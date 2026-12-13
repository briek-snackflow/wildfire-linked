<script setup lang="ts">
import { Copy, ExternalLink } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { computed, reactive, ref, useId, watch } from 'vue'
import BaseButton from '@/components/atoms/BaseButton.vue'
import BaseInput from '@/components/atoms/BaseInput.vue'
import BaseSelect from '@/components/atoms/BaseSelect.vue'
import FilterField from '@/components/molecules/FilterField.vue'
import { ALL_CAUSES, ALL_MUNICIPALITIES, ALL_PROVINCES, ALL_VEGETATIONS } from '@/constants/filters'
import { customFeedUrl, MAX_FEED_AREA, parseFeedArea } from '@/lib/feeds'
import { causeOptions as causeTree, fetchLookups } from '@/lib/lookups'
import type { SelectOption } from '@/types/filters'

// Een eigen feed samenstellen. Er is geen account: de filters staan in het adres van de feed zelf.
// Het formulier verstuurt dus niets, het bouwt enkel dat adres terwijl je kiest.

// Brussel is een gewest zonder provincies. In de keuzelijst staat het tussen de provincies.
const BRUSSELS = 'brussels'
const ONE_HOUR = 60 * 60 * 1000

const { data: lookups, error } = useQuery({
  key: ['lookups'],
  query: fetchLookups,
  staleTime: ONE_HOUR,
})

const form = reactive({
  place: '',
  municipality: '',
  vegetation: '',
  cause: '',
  minArea: '',
})

const areaId = useId()
const areaErrorId = useId()
const urlId = useId()

const placeOptions = computed<SelectOption[]>(() => [
  { value: '', label: ALL_PROVINCES },
  ...(lookups.value?.provinces ?? []).map(({ id, name }) => ({ value: id, label: name })),
  { value: BRUSSELS, label: 'Brussel' },
])

// Enkel de gemeenten van de gekozen provincie (of van Brussel).
const municipalityOptions = computed<SelectOption[]>(() => [
  { value: '', label: ALL_MUNICIPALITIES },
  ...(lookups.value?.municipalities ?? [])
    .filter(
      (municipality) =>
        !form.place ||
        (form.place === BRUSSELS
          ? municipality.region === BRUSSELS
          : municipality.province_id === form.place),
    )
    .map(({ id, name }) => ({ value: id, label: name })),
])

const vegetationOptions = computed<SelectOption[]>(() => [
  { value: '', label: ALL_VEGETATIONS },
  ...(lookups.value?.vegetations ?? []).map(({ id, name }) => ({ value: id, label: name })),
])

const causeOptions = computed<SelectOption[]>(() => [
  { value: '', label: ALL_CAUSES },
  ...causeTree(lookups.value?.causes ?? []),
])

// Past de gekozen gemeente niet meer bij de provincie, dan valt die keuze weg.
watch(municipalityOptions, (options) => {
  if (form.municipality && !options.some((option) => option.value === form.municipality)) {
    form.municipality = ''
  }
})

// Een gewoon tekstveld, zodat ook 2,5 met een komma mag.
const areaInvalid = computed(
  () => form.minArea.trim() !== '' && parseFeedArea(form.minArea) === null,
)

const path = computed(() =>
  customFeedUrl({
    region: form.place === BRUSSELS ? BRUSSELS : '',
    province: form.place === BRUSSELS ? '' : form.place,
    municipality: form.municipality,
    cause: form.cause,
    vegetation: form.vegetation,
    minArea: form.minArea,
  }),
)

// Het volledige adres, om in een feedlezer te plakken.
const url = computed(() => new URL(path.value, window.location.origin).href)

const copyStatus = ref('')

// Na een nieuwe keuze klopt "gekopieerd" niet meer.
watch(url, () => {
  copyStatus.value = ''
})

async function copy(): Promise<void> {
  try {
    await navigator.clipboard.writeText(url.value)
    copyStatus.value = 'Het adres is gekopieerd.'
  } catch {
    copyStatus.value = 'Kopiëren lukte niet. Selecteer het adres en kopieer het zelf.'
  }
}
</script>

<template>
  <form class="custom-feed" aria-labelledby="custom-feed-title" @submit.prevent="copy">
    <h2 id="custom-feed-title">Maak je eigen feed</h2>
    <p>
      Kies wat je wil volgen. Het adres hieronder verandert mee. Plak het in je feedlezer en je
      krijgt enkel de branden die bij je keuze passen. Je hebt geen account nodig: je keuze staat in
      het adres zelf.
    </p>

    <p v-if="error" class="custom-feed_error" role="alert">
      De keuzelijsten konden niet geladen worden. Probeer het later opnieuw.
    </p>

    <div class="custom-feed_fields">
      <FilterField label="Provincie">
        <BaseSelect v-model="form.place" :options="placeOptions" />
      </FilterField>
      <FilterField label="Gemeente">
        <BaseSelect v-model="form.municipality" :options="municipalityOptions" />
      </FilterField>
      <FilterField label="Vegetatie">
        <BaseSelect v-model="form.vegetation" :options="vegetationOptions" />
      </FilterField>
      <FilterField label="Oorzaak">
        <BaseSelect v-model="form.cause" :options="causeOptions" />
      </FilterField>
      <div class="custom-feed_field">
        <label :for="areaId">Minstens zo groot (in hectare)</label>
        <BaseInput
          :id="areaId"
          v-model="form.minArea"
          inputmode="decimal"
          autocomplete="off"
          placeholder="Bv. 1"
          :invalid="areaInvalid"
          :aria-describedby="areaInvalid ? areaErrorId : undefined"
        />
        <p v-if="areaInvalid" :id="areaErrorId" class="custom-feed_error">
          Geef een getal van 0 tot {{ MAX_FEED_AREA }}.
        </p>
      </div>
    </div>

    <div class="custom-feed_result">
      <label :for="urlId">Het adres van je feed</label>
      <output :id="urlId" class="custom-feed_url">{{ url }}</output>
      <div class="custom-feed_actions">
        <BaseButton type="submit" variant="secondary" size="sm">
          <Copy aria-hidden="true" />
          Kopieer het adres
        </BaseButton>
        <a :href="path" class="custom-feed_open" type="application/rss+xml">
          <ExternalLink aria-hidden="true" />
          Open de feed
        </a>
      </div>
      <p class="custom-feed_status" role="status">{{ copyStatus }}</p>
    </div>
  </form>
</template>

<style scoped lang="scss">
.custom-feed {
  display: flex;
  flex-direction: column;
  gap: spacing(4);
  max-width: 48rem;
  margin-top: spacing(10);
  padding-top: spacing(6);
  border-top: 0.0625rem solid $color-border;

  &_fields {
    display: grid;
    gap: spacing(4);

    @include respond-to('md') {
      grid-template-columns: repeat(2, 1fr);
    }
  }

  &_field {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    @include text-style('small');
  }

  &_result {
    display: flex;
    flex-direction: column;
    gap: spacing(2);
    padding: spacing(4);
    background-color: $color-surface;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;

    label {
      font-weight: 600;
      @include text-style('small');
    }
  }

  &_url {
    display: block;
    font-family: monospace;
    overflow-wrap: anywhere;
  }

  &_actions {
    display: flex;
    flex-wrap: wrap;
    gap: spacing(4);
    align-items: center;
  }

  &_open {
    display: inline-flex;
    gap: spacing(2);
    align-items: center;
    font-weight: 600;
    @include text-style('small');

    svg {
      flex-shrink: 0;
      width: 1rem;
      height: 1rem;
    }
  }

  &_status {
    min-height: 1.25rem;
    color: $color-text-muted;
    @include text-style('small');
  }

  &_error {
    color: $color-danger;
    @include text-style('small');
  }
}
</style>
