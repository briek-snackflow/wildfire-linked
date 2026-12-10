<script setup lang="ts">
import { Rss } from '@lucide/vue'
import { useQuery } from '@pinia/colada'
import { computed } from 'vue'
import BaseSkeleton from '@/components/atoms/BaseSkeleton.vue'
import { fetchFeeds, type Feed, type FeedGroup } from '@/lib/feeds'

const { data, error, isPending } = useQuery({ key: ['feeds'], query: fetchFeeds })

const GROUPS: { group: FeedGroup; title: string }[] = [
  { group: 'alle', title: 'Alle branden' },
  { group: 'provincie', title: 'Per provincie' },
  { group: 'vegetatie', title: 'Per vegetatie' },
]

const groups = computed(() =>
  GROUPS.map(({ group, title }) => ({
    title,
    feeds: (data.value ?? []).filter((feed: Feed) => feed.group === group),
  })),
)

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

    <p v-if="error" class="feeds_error">De feeds konden niet geladen worden. Probeer het later opnieuw.</p>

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
}
</style>
