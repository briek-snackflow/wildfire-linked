import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import BaseSkeleton from '../BaseSkeleton.vue'

describe('BaseSkeleton', () => {
  it('is a placeholder that screen readers skip', () => {
    const skeleton = mount(BaseSkeleton).find('.skeleton')

    expect(skeleton.attributes('aria-hidden')).toBe('true')
    expect(skeleton.text()).toBe('')
  })

  it('takes the full width unless told otherwise', () => {
    expect(mount(BaseSkeleton).find('.skeleton').attributes('style')).toContain('width: 100%')
    expect(
      mount(BaseSkeleton, { props: { width: '6rem' } })
        .find('.skeleton')
        .attributes('style'),
    ).toContain('width: 6rem')
  })
})
