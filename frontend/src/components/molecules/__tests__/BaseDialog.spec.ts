import { describe, it, expect } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import BaseDialog from '../BaseDialog.vue'

function mountDialog(open: boolean, description?: string) {
  return mount(BaseDialog, {
    props: { open, title: 'Uitleg', description, 'onUpdate:open': () => {} },
    slots: { default: '<p>Inhoud</p><input autofocus aria-label="Veld" />' },
    attachTo: document.body,
  })
}

const dialog = () => document.body.querySelector<HTMLElement>('[role="dialog"]')

describe('BaseDialog', () => {
  it('shows the content only while it is open', async () => {
    const wrapper = mountDialog(false)
    expect(dialog()).toBeNull()

    await wrapper.setProps({ open: true })
    await flushPromises()

    expect(dialog()?.textContent).toContain('Inhoud')
  })

  it('is a modal dialog named after its title and description', async () => {
    mountDialog(true, 'Korte uitleg')
    await flushPromises()

    const titleId = dialog()?.getAttribute('aria-labelledby') ?? ''
    const descriptionId = dialog()?.getAttribute('aria-describedby') ?? ''

    expect(document.getElementById(titleId)?.tagName).toBe('H2')
    expect(document.getElementById(titleId)?.textContent).toBe('Uitleg')
    expect(document.getElementById(descriptionId)?.textContent?.trim()).toBe('Korte uitleg')
  })

  it('puts the focus on a field with autofocus', async () => {
    mountDialog(true)
    await flushPromises()

    expect(document.activeElement?.getAttribute('aria-label')).toBe('Veld')
  })

  it('closes with the close button', async () => {
    const wrapper = mountDialog(true)
    await flushPromises()

    document.body.querySelector<HTMLElement>('button[aria-label="Sluiten"]')?.click()
    await flushPromises()

    expect(wrapper.emitted('update:open')?.[0]).toEqual([false])
  })

  it('closes with the Escape key', async () => {
    const wrapper = mountDialog(true)
    await flushPromises()

    document.activeElement?.dispatchEvent(
      new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }),
    )
    await flushPromises()

    expect(wrapper.emitted('update:open')?.[0]).toEqual([false])
  })
})
