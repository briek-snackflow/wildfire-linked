import { ToastProvider, ToastViewport } from 'reka-ui'
import { type Component, defineComponent, h } from 'vue'

export function withToasts(component: Component) {
  return defineComponent({
    inheritAttrs: false,
    setup(_, { attrs, slots }) {
      return () =>
        h(ToastProvider, null, {
          default: () => [h(component, attrs, slots), h(ToastViewport)],
        })
    },
  })
}
