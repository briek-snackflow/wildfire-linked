import { onScopeDispose, toValue, watch, type MaybeRefOrGetter } from 'vue'

export interface FeedLink {
  title: string
  url: string
}

// Zet <link rel="alternate" type="application/rss+xml"> in de head van de pagina. Zo vindt een browser
// of feedlezer de feeds die bij deze pagina horen (autodiscovery), bv. die van de gemeente van een brand.
// De link naar alle branden staat al vast in index.html. Verlaat je de pagina, dan gaan de links weer weg.
export function useFeedLinks(feeds: MaybeRefOrGetter<FeedLink[]>): void {
  let links: HTMLLinkElement[] = []

  function clear(): void {
    links.forEach((link) => link.remove())
    links = []
  }

  watch(
    () => toValue(feeds),
    (current) => {
      clear()

      links = current.map(({ title, url }) => {
        const link = document.createElement('link')

        link.rel = 'alternate'
        link.type = 'application/rss+xml'
        link.title = title
        link.href = url

        return document.head.appendChild(link)
      })
    },
    { immediate: true },
  )

  onScopeDispose(clear)
}
