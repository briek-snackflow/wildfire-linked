import { mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { defineComponent, h, nextTick, ref } from 'vue'
import { useFeedLinks, type FeedLink } from '../useFeedLinks'

const genk = { title: 'Natuurbranden in Genk', url: '/feeds/gemeente/genk.xml' }
const limburg = { title: 'Natuurbranden in Limburg', url: '/feeds/provincie/limburg.xml' }

function links(): { title: string; href: string | null }[] {
  return [
    ...document.head.querySelectorAll<HTMLLinkElement>(
      'link[rel="alternate"][type="application/rss+xml"]',
    ),
  ].map((link) => ({ title: link.title, href: link.getAttribute('href') }))
}

function mountWith(feeds: FeedLink[]) {
  const current = ref(feeds)
  const wrapper = mount(
    defineComponent({
      setup() {
        useFeedLinks(current)

        return () => h('div')
      },
    }),
  )

  return { current, wrapper }
}

describe('useFeedLinks', () => {
  afterEach(() => {
    document.head.innerHTML = ''
  })

  it('puts a link in the head for every feed, so a feed reader finds them', () => {
    mountWith([genk, limburg])

    expect(links()).toEqual([
      { title: 'Natuurbranden in Genk', href: '/feeds/gemeente/genk.xml' },
      { title: 'Natuurbranden in Limburg', href: '/feeds/provincie/limburg.xml' },
    ])
  })

  it('replaces the links when the feeds change', async () => {
    const { current } = mountWith([genk])

    current.value = [limburg]
    await nextTick()

    expect(links().map((link) => link.href)).toEqual(['/feeds/provincie/limburg.xml'])
  })

  it('removes the links when you leave the page', () => {
    const { wrapper } = mountWith([genk, limburg])

    wrapper.unmount()

    expect(links()).toEqual([])
  })
})
