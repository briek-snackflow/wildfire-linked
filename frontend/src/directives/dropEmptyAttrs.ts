import type { Directive, DirectiveBinding } from 'vue'

function drop(element: HTMLElement, binding: DirectiveBinding<string[]>): void {
  const elements = binding.modifiers.deep
    ? [element, ...element.querySelectorAll<HTMLElement>('*')]
    : [element]

  for (const target of elements) {
    for (const name of binding.value) {
      const value = target.getAttribute(name)

      if (value === '' || value === 'false') {
        target.removeAttribute(name)
      }
    }
  }
}

export const vDropEmptyAttrs: Directive<HTMLElement, string[]> = {
  mounted: drop,
  updated: drop,
}
