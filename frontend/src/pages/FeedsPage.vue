<script setup lang="ts">
import { Rss } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { computed } from 'vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import CustomFeedForm from '@/components/organisms/CustomFeedForm.vue'
import { feedsByArea, fetchFeeds, type Feed, type FeedGroup } from '@/lib/feeds'

const { data, error, isPending } = useQuery({ key: ['feeds'], query: fetchFeeds })

const GROUPS: { group: FeedGroup; title: string }[] = [
  { group: 'alle', title: 'Alle branden' },
  { group: 'provincie', title: 'Per provincie en Brussel' },
  { group: 'vegetatie', title: 'Per vegetatie' },
]

const groups = computed(() =>
  GROUPS.map(({ group, title }) => ({
    title,
    feeds: (data.value ?? []).filter((feed: Feed) => feed.group === group),
  })),
)

// De gemeentefeeds zijn met te veel voor één lijst. Ze staan per provincie, en je klapt open wat je zoekt.
const areas = computed(() => feedsByArea(data.value ?? []))

function count(feeds: Feed[]): string {
  return feeds.length === 1 ? '1 gemeente' : `${feeds.length} gemeenten`
}

// Het account in de fediverse (ActivityPub), bv. @branden@localhost:5180. De backend luistert
// naar die naam via WebFinger (/.well-known/webfinger), de host is die van de site zelf.
const handle = `@branden@${window.location.host}`

// Het volledige adres, om in een feedlezer te plakken.
function fullUrl(feed: Feed): string {
  return new URL(feed.url, window.location.origin).href
}
</script>

<template>
  <section class="container page feeds">
    <h1>RSS-feeds</h1>
    <p class="page_intro">
      Volg nieuwe natuurbranden in je feedlezer. Kopieer het adres van een feed en plak het in een
      app zoals Feedly, NetNewsWire of Thunderbird. Komt er een brand bij, dan staat ze meteen
      bovenaan in de feeds waar ze bij hoort.
    </p>

    <p v-if="error" class="feeds_error">
      De feeds konden niet geladen worden. Probeer het later opnieuw.
    </p>

    <div v-else-if="isPending" class="feeds_groups" aria-busy="true">
      <ul v-for="n in 3" :key="n" class="feeds_list">
        <li v-for="line in 4" :key="line"><BaseSkeleton width="12rem" /></li>
      </ul>
    </div>

    <div v-else class="feeds_groups">
      <section v-for="group in groups" :key="group.title" class="feeds_group">
        <h2>{{ group.title }}</h2>
        <ul class="feeds_list">
          <li v-for="feed in group.feeds" :key="feed.url">
            <a :href="feed.url" class="feeds_link" type="application/rss+xml">
              <Rss aria-hidden="true" />
              {{ feed.title }}
            </a>
            <code class="feeds_url">{{ fullUrl(feed) }}</code>
          </li>
        </ul>
      </section>
    </div>

    <section
      v-if="areas.length > 0"
      class="feeds_municipalities"
      aria-labelledby="municipalities-title"
    >
      <h2 id="municipalities-title">Per gemeente</h2>
      <p>Kies een provincie om de feeds van haar gemeenten te zien.</p>
      <div class="feeds_areas">
        <details v-for="area in areas" :key="area.area" class="feeds_area">
          <summary>
            {{ area.area }}
            <span class="feeds_count">{{ count(area.feeds) }}</span>
          </summary>
          <ul class="feeds_list">
            <li v-for="feed in area.feeds" :key="feed.url">
              <a :href="feed.url" class="feeds_link" type="application/rss+xml" :title="feed.title">
                <Rss aria-hidden="true" />
                {{ feed.name }}
              </a>
              <code class="feeds_url">{{ fullUrl(feed) }}</code>
            </li>
          </ul>
        </details>
      </div>
    </section>

    <CustomFeedForm />

    <section class="feeds_fediverse" aria-labelledby="fediverse-title">
      <h2 id="fediverse-title">Volgen in Mastodon</h2>
      <p>
        De branden hebben ook een account in de fediverse. Zoek in Mastodon (of een andere app die
        ActivityPub spreekt) naar dit account en volg het. Elke nieuwe brand verschijnt dan als
        bericht in je tijdlijn.
      </p>
      <code class="feeds_handle">{{ handle }}</code>
      <p class="feeds_url">
        Een server op het internet kan een site op localhost niet bereiken. Lokaal werkt dit dus
        enkel als de site een publiek adres heeft.
      </p>
    </section>
  </section>
</template>

<style scoped lang="scss">
.feeds {
  &_groups {
    display: grid;
    gap: spacing(6);
    margin-top: spacing(6);

    @include respond-to('md') {
      grid-template-columns: repeat(3, 1fr);
    }
  }

  &_group h2 {
    margin-bottom: spacing(3);
  }

  &_list {
    display: flex;
    flex-direction: column;
    gap: spacing(3);
    padding: 0;
    list-style: none;
  }

  &_link {
    display: inline-flex;
    gap: spacing(2);
    align-items: center;
    font-weight: 600;

    svg {
      flex-shrink: 0;
      width: 1.125rem;
      height: 1.125rem;
    }
  }

  &_url {
    display: block;
    color: $color-text-muted;
    overflow-wrap: anywhere;
    @include text-style('small');
  }

  &_error {
    margin-top: spacing(6);
  }

  &_municipalities {
    display: flex;
    flex-direction: column;
    gap: spacing(3);
    margin-top: spacing(10);
    padding-top: spacing(6);
    border-top: 0.0625rem solid $color-border;
  }

  &_areas {
    display: grid;
    gap: spacing(3);
    align-items: start;

    @include respond-to('md') {
      grid-template-columns: repeat(3, 1fr);
    }
  }

  &_area {
    padding: spacing(3) spacing(4);
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;

    summary {
      font-weight: 600;
      cursor: pointer;
    }

    .feeds_list {
      margin-top: spacing(3);
    }
  }

  &_count {
    margin-left: spacing(2);
    font-weight: 400;
    color: $color-text-muted;
    @include text-style('small');
  }

  &_fediverse {
    display: flex;
    flex-direction: column;
    gap: spacing(3);
    max-width: 40rem;
    margin-top: spacing(10);
    padding-top: spacing(6);
    border-top: 0.0625rem solid $color-border;
  }

  &_handle {
    align-self: flex-start;
    padding: spacing(2) spacing(3);
    font-weight: 600;
    overflow-wrap: anywhere;
    background-color: $color-surface;
    border: 0.0625rem solid $color-border;
    border-radius: $radius-md;
  }
}
</style>
