import { describe, it, expect } from 'vitest'
import { flushPromises, mount, RouterLinkStub } from '@vue/test-utils'
import MapHelpDialog from '../MapHelpDialog.vue'

describe('MapHelpDialog', () => {
  it('explains the app after a click on the question mark', async () => {
    const wrapper = mount(MapHelpDialog, {
      global: { stubs: { RouterLink: RouterLinkStub } },
      attachTo: document.body,
    })

    expect(document.body.textContent).not.toContain('112')

    await wrapper.find('.help_toggle').trigger('click')
    await flushPromises()

    expect(document.body.textContent).toContain('Bel meteen 112')
    expect(document.body.textContent).toContain('Mijn locatie')
    expect(wrapper.findAllComponents(RouterLinkStub).map((link) => link.props('to'))).toEqual([
      '/privacy',
      '/cookies',
    ])
  })
})
