import { defineStore } from 'pinia'
import { ref } from 'vue'
import { DEFAULT_LOCALE } from '@/constants/locales'
import type { Locale } from '@/types/locale'

export const useLocaleStore = defineStore('locale', () => {
  const locale = ref<Locale>(DEFAULT_LOCALE)

  function setLocale(value: Locale): void {
    locale.value = value
  }

  return { locale, setLocale }
})
