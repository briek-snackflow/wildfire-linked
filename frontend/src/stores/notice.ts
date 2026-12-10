import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

export interface Notice {
  title: string
  text?: string
  error?: boolean
}

export const useNoticeStore = defineStore('notice', () => {
  const notice = ref<Notice | null>(null)
  const open = computed({
    get: () => notice.value !== null,
    set: (value: boolean) => {
      if (!value) notice.value = null
    },
  })

  function show(next: Notice): void {
    notice.value = next
  }

  return { notice, open, show }
})
