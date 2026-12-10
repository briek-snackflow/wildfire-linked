import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import DetailCard from '../DetailCard.vue'
import FactList from '../FactList.vue'

describe('FactList and DetailCard', () => {
  it('shows the facts as terms and values in a card with its own heading', () => {
    const wrapper = mount(DetailCard, {
      props: { title: 'Oorzaak', description: 'Volgens de brandweer.' },
      slots: { default: () => [] },
    })
    const heading = wrapper.find('h2')

    expect(heading.text()).toBe('Oorzaak')
    expect(wrapper.find('section').attributes('aria-labelledby')).toBe(heading.attributes('id'))
    expect(wrapper.text()).toContain('Volgens de brandweer.')

    const list = mount(FactList, { props: { items: [['Oorzaak', 'Bliksem']] } })

    expect(list.find('dt').text()).toBe('Oorzaak')
    expect(list.find('dd').text()).toBe('Bliksem')
  })
})
