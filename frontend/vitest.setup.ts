import { PiniaColada } from '@pinia/colada'
import { config } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, vi } from 'vitest'
import { createApp } from 'vue'

const store = new Map<string, string>()

vi.stubGlobal('localStorage', {
  getItem: (key: string) => store.get(key) ?? null,
  setItem: (key: string, value: string) => store.set(key, String(value)),
  removeItem: (key: string) => store.delete(key),
  clear: () => store.clear(),
})

vi.stubGlobal('matchMedia', (query: string) => ({
  matches: false,
  media: query,
  addEventListener() {},
  removeEventListener() {},
}))

vi.stubGlobal(
  'ResizeObserver',
  class {
    observe() {}
    unobserve() {}
    disconnect() {}
  },
)
Element.prototype.scrollIntoView = function () {}

// jsdom kan niet tekenen op een canvas. De heatmap van OpenLayers tekent zijn kleurverloop al bij het
// aanmaken van de laag, dus geven we een 2D-context die niets doet.
HTMLCanvasElement.prototype.getContext = function (this: HTMLCanvasElement) {
  return {
    canvas: this,
    createLinearGradient: () => ({ addColorStop() {} }),
    fillRect() {},
  } as unknown as CanvasRenderingContext2D
} as HTMLCanvasElement['getContext']
Element.prototype.hasPointerCapture = () => false
Element.prototype.releasePointerCapture = function () {}

beforeEach(() => {
  localStorage.clear()

  const pinia = createPinia()

  createApp({}).use(pinia).use(PiniaColada)
  setActivePinia(pinia)
  config.global.plugins = [pinia, PiniaColada]
})

afterEach(() => {
  document.body.innerHTML = ''
})
