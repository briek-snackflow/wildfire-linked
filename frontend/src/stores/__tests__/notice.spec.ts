import { describe, expect, it } from 'vitest'
import { useNoticeStore } from '../notice'

describe('notice store', () => {
  it('keeps one message for the whole app until it is closed', () => {
    const store = useNoticeStore()

    expect(store.open).toBe(false)

    store.show({ title: 'Brand verwijderd' })
    expect(store.open).toBe(true)
    expect(store.notice?.title).toBe('Brand verwijderd')

    store.open = false
    expect(store.notice).toBeNull()
  })
})
