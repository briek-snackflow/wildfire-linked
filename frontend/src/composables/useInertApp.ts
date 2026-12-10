import { onScopeDispose, watch, type Ref } from 'vue'

function setInert(inert: boolean): void {
  document.getElementById('app')?.toggleAttribute('inert', inert)
}

export function useInertApp(active: Ref<boolean>): void {
  watch(active, setInert)
  onScopeDispose(() => {
    if (active.value) setInert(false)
  })
}
