import { describe, it, expect, beforeEach, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { createRouter, createMemoryHistory } from 'vue-router'
import App from '../App.vue'
import { routes } from '@/router'

async function mountAt(path: string) {
  const router = createRouter({ history: createMemoryHistory(), routes })
  await router.push(path)
  await router.isReady()

  return mount(App, { global: { plugins: [router] } })
}

describe('App', () => {
  beforeEach(() => {
    vi.restoreAllMocks()
  })

  it('shows the map without header and footer', async () => {
    const wrapper = await mountAt('/')

    expect(wrapper.find('main h1').text()).toBe('Fictieve natuurbranden')
    expect(wrapper.find('main .map').exists()).toBe(true)
    expect(wrapper.find('.header').exists()).toBe(false)
    expect(wrapper.find('footer.footer').exists()).toBe(false)
  })

  it('has a skip link to the content on a normal page', async () => {
    const wrapper = await mountAt('/bestaat-niet')

    expect(wrapper.find('.skip-link').attributes('href')).toBe('#main')
    expect(wrapper.find('main').attributes('id')).toBe('main')
  })

  it('moves the focus to the new heading after going to another page', async () => {
    const router = createRouter({ history: createMemoryHistory(), routes })
    await router.push('/bestaat-niet')
    await router.isReady()
    const wrapper = mount(App, { global: { plugins: [router] }, attachTo: document.body })

    await router.push('/ook-niet')
    await flushPromises()

    expect(document.activeElement?.textContent).toBe('Pagina niet gevonden')
    wrapper.unmount()
  })

  it('shows a not-found page for an unknown url', async () => {
    const wrapper = await mountAt('/bestaat-niet')

    expect(wrapper.find('main h1').text()).toBe('Pagina niet gevonden')
  })
})
