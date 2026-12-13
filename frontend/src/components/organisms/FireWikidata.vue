<script setup lang="ts">
import { ExternalLink } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { VisuallyHidden } from 'reka-ui'
import { computed } from 'vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import DetailCard from '@/components/molecules/DetailCard.vue'
import FactList from '@/components/molecules/FactList.vue'
import { isWebLink } from '@/helpers/fireDetail'
import {
  fetchWikidata,
  imageName,
  imagePage,
  municipalityFacts,
  thumbnail,
  WikidataError,
} from '@/lib/wikidata'

// Wat Wikidata over de gemeente van de brand weet. Dit kaartje laadt los van de rest van de pagina:
// de eerste vraag aan Wikidata kan tot een halve minuut duren, en daar wacht de pagina niet op.

const props = defineProps<{
  fireId: number
  municipality: string
}>()

const { data, status, error } = useQuery({
  key: () => ['fire-wikidata', props.fireId],
  query: () => fetchWikidata(props.fireId),
  // Wikidata verandert zelden. Binnen een kwartier vragen we het niet opnieuw aan de backend.
  staleTime: 15 * 60 * 1000,
})

const facts = computed(() => (data.value ? municipalityFacts(data.value.wikidata) : []))
const errorText = computed(() =>
  error.value instanceof WikidataError ? error.value.message : 'Wikidata kon niet gevraagd worden.',
)
</script>

<template>
  <DetailCard
    :title="`${municipality} volgens Wikidata`"
    description="Niet uit onze data, maar live gevraagd aan Wikidata via de owl:sameAs van de gemeente."
  >
    <p v-if="status === 'error'" class="fire-wikidata_note">{{ errorText }}</p>

    <div v-else-if="!data" class="fire-wikidata_loading" aria-busy="true">
      <BaseSkeleton width="100%" class="fire-wikidata_skeleton" />
      <p class="fire-wikidata_note">
        Wikidata wordt gevraagd. De eerste keer kan dat tot een halve minuut duren.
      </p>
    </div>

    <template v-else>
      <figure v-if="data.wikidata.image" class="fire-wikidata_figure">
        <img
          :src="thumbnail(data.wikidata.image)"
          :alt="imageName(data.wikidata.image)"
          class="fire-wikidata_image"
          loading="lazy"
          width="640"
          height="400"
        />
        <figcaption class="fire-wikidata_note">
          Foto:
          <a
            :href="imagePage(data.wikidata.image)"
            target="_blank"
            rel="noopener noreferrer"
            class="fire-wikidata_link"
          >
            Wikimedia Commons (maker en licentie)
            <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
          </a>
        </figcaption>
      </figure>

      <FactList :items="facts" />

      <ul class="fire-wikidata_links">
        <li v-if="isWebLink(data.wikidata.website)">
          <a
            :href="data.wikidata.website"
            target="_blank"
            rel="noopener noreferrer"
            class="fire-wikidata_link"
          >
            Website van de gemeente
            <ExternalLink aria-hidden="true" />
            <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
          </a>
        </li>
        <li v-if="isWebLink(data.wikidata.uri)">
          <a
            :href="data.wikidata.uri"
            target="_blank"
            rel="noopener noreferrer"
            class="fire-wikidata_link"
          >
            {{ municipality }} op Wikidata
            <ExternalLink aria-hidden="true" />
            <VisuallyHidden>(opent in een nieuw venster)</VisuallyHidden>
          </a>
        </li>
      </ul>

      <details class="fire-wikidata_details">
        <summary>Toon SPARQL</summary>
        <pre tabindex="0"><code>{{ data.query }}</code></pre>
      </details>
    </template>
  </DetailCard>
</template>

<style scoped lang="scss">
.fire-wikidata {
  &_skeleton {
    height: 10rem;
  }

  &_loading {
    display: flex;
    flex-direction: column;
    gap: spacing(2);
  }

  &_figure {
    display: flex;
    flex-direction: column;
    gap: spacing(1);
    margin: 0;
  }

  &_image {
    width: 100%;
    height: auto;
    aspect-ratio: 16 / 10;
    object-fit: cover;
    background-color: $color-surface;
    border-radius: $radius-md;
  }

  &_note {
    color: $color-text-muted;
    @include text-style('small');
  }

  &_links {
    display: flex;
    flex-wrap: wrap;
    gap: spacing(2) spacing(4);
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &_link {
    display: inline-flex;
    align-items: center;
    gap: spacing(1);
    @include text-style('small');

    svg {
      width: 0.875rem;
      height: 0.875rem;
    }
  }

  &_details {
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
}
</style>
