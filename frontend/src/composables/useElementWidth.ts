import { onScopeDispose, ref, watch, type Ref } from 'vue'

export function useElementWidth(element: Readonly<Ref<HTMLElement | null>>, fallback = 600) {
  const width = ref(fallback)
  const observer = new ResizeObserver(([entry]) => {
    if (entry && entry.contentRect.width > 0) width.value = entry.contentRect.width
  })

  watch(
    element,
    (current, previous) => {
      if (previous) observer.unobserve(previous)
      if (!current) return

      width.value = current.clientWidth || fallback
      observer.observe(current)
    },
    { flush: 'post', immediate: true },
  )

  onScopeDispose(() => observer.disconnect())

  return width
}
