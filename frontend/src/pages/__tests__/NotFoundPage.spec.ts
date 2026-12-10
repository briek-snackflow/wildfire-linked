import { mount, RouterLinkStub } from '@vue/test-utils'
import { describe, it, expect } from 'vitest'
import NotFoundPage from '../NotFoundPage.vue'

function mountPage() {
  return mount(NotFoundPage, { global: { stubs: { RouterLink: RouterLinkStub } } })
}

describe('NotFoundPage', () => {
  it('has one clear title', () => {
    const headings = mountPage().findAll('h1')

    expect(headings).toHaveLength(1)
    expect(headings[0]?.text()).toBe('Pagina niet gevonden')
  })

  it('explains that the page has gone out', () => {
    expect(mountPage().find('.page_intro').text()).toContain('Deze pagina is uitgedoofd.')
  })

  it('has a button back to the map', () => {
    const link = mountPage().findComponent(RouterLinkStub)

    expect(link.props('to')).toBe('/')
    expect(link.text()).toBe('Terug naar de kaart')
    expect(link.classes()).toContain('button--primary')
  })

  it('shows the flame without exposing it to screen readers', () => {
    expect(mountPage().find('svg.flame').attributes('aria-hidden')).toBe('true')
  })
})
