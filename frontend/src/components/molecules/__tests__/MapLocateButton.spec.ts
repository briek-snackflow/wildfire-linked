import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import { withToasts } from '@/test-utils/withToasts'
import MapLocateButton from '../MapLocateButton.vue'

function mountButton(props: { status: string; error: string | null }) {
  const wrapper = mount(withToasts(MapLocateButton), { props, attachTo: document.body })

  return { wrapper, button: wrapper.findComponent(MapLocateButton) }
}

describe('MapLocateButton', () => {
  it('is a toggle button that asks to show the location', async () => {
    const { wrapper, button } = mountButton({ status: 'idle', error: null })
    const toggle = wrapper.find('button')

    expect(toggle.attributes('aria-label')).toBe('Mijn locatie')
    expect(toggle.attributes('aria-pressed')).toBe('false')

    await toggle.trigger('click')

    expect(button.emitted('toggle')).toHaveLength(1)
  })

  it('is pressed while the location is shown', () => {
    const { wrapper } = mountButton({ status: 'active', error: null })

    expect(wrapper.find('button').attributes('aria-pressed')).toBe('true')
    expect(wrapper.text()).toContain('Je locatie staat als blauw punt op de kaart.')
  })

  it('shows the error as a message that you can close', async () => {
    const { button } = mountButton({ status: 'error', error: 'Geen toestemming' })
    await flushPromises()

    const toast = document.body.querySelector('.toast')
    expect(toast?.textContent).toContain('Geen toestemming')

    toast?.querySelector<HTMLButtonElement>('[aria-label="Melding sluiten"]')?.click()
    await flushPromises()

    expect(button.emitted('dismiss')).toHaveLength(1)
  })
})
