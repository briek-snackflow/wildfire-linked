import { describe, it, expect, vi } from 'vitest'
import { flushPromises, mount } from '@vue/test-utils'
import CoordinateBox from '../CoordinateBox.vue'
import { withToasts } from '@/test-utils/withToasts'

function mountBox() {
  return mount(withToasts(CoordinateBox), {
    props: { label: 'Ontstekingspunt', coordinates: [4.811351, 50.951295] },
    attachTo: document.body,
  })
}

describe('CoordinateBox', () => {
  it('shows the coordinates in decimals and in degrees with a link to OpenStreetMap', () => {
    const wrapper = mountBox()

    expect(wrapper.find('.coordinates_decimal').text()).toBe('50.951295, 4.811351')
    expect(wrapper.find('.coordinates_dms').text()).toBe('50°57′04.7″N 4°48′40.9″O')
    expect(wrapper.find('a').attributes('href')).toContain('mlat=50.951295&mlon=4.811351')
    expect(wrapper.find('a').attributes('rel')).toBe('noopener noreferrer')
    wrapper.unmount()
  })

  it('copies the coordinates and says so', async () => {
    const writeText = vi.fn<Clipboard['writeText']>().mockResolvedValue(undefined)
    vi.stubGlobal('navigator', { clipboard: { writeText } })
    const wrapper = mountBox()

    await wrapper.find('button').trigger('click')
    await flushPromises()

    expect(writeText).toHaveBeenCalledWith('50.951295, 4.811351')
    expect(document.body.textContent).toContain('Ontstekingspunt gekopieerd')
    wrapper.unmount()
  })

  it('says so when copying fails', async () => {
    vi.stubGlobal('navigator', {
      clipboard: { writeText: vi.fn<Clipboard['writeText']>().mockRejectedValue(new Error()) },
    })
    const wrapper = mountBox()

    await wrapper.find('button').trigger('click')
    await flushPromises()

    expect(document.body.textContent).toContain('Kopiëren lukte niet')
    wrapper.unmount()
  })
})
