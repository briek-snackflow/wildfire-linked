import { describe, it, expect } from 'vitest'
import { mount, RouterLinkStub } from '@vue/test-utils'
import TheFooter from '../TheFooter.vue'

function mountFooter() {
  return mount(TheFooter, { global: { stubs: { RouterLink: RouterLinkStub } } })
}

describe('TheFooter', () => {
  it('shows the copyright with the current year', () => {
    expect(mountFooter().text()).toContain(`© ${new Date().getFullYear()} Wildfire Cases Linked`)
  })

  it('links to the RSS feeds', () => {
    expect(mountFooter().findComponent(RouterLinkStub).props('to')).toBe('/feeds')
  })
})
