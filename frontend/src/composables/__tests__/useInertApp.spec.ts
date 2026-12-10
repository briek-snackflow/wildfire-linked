import { describe, it, expect } from 'vitest'
import { effectScope, nextTick, ref } from 'vue'
import { useInertApp } from '../useInertApp'

describe('useInertApp', () => {
  it('makes the app inert while a modal layer is open', async () => {
    document.body.innerHTML = '<div id="app"></div>'
    const app = document.getElementById('app')!
    const open = ref(false)
    const scope = effectScope()
    scope.run(() => useInertApp(open))

    open.value = true
    await nextTick()
    expect(app.hasAttribute('inert')).toBe(true)

    open.value = false
    await nextTick()
    expect(app.hasAttribute('inert')).toBe(false)

    open.value = true
    await nextTick()
    scope.stop()
    expect(app.hasAttribute('inert')).toBe(false)
  })
})
