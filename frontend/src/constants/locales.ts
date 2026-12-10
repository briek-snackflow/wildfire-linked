import type { Locale, LocaleOption } from '@/types/locale'

export const DEFAULT_LOCALE: Locale = 'nl'

export const LOCALES: LocaleOption[] = [
  { value: 'nl', label: 'Nederlands' },
  { value: 'fr', label: 'Français' },
  { value: 'en', label: 'English' },
  { value: 'de', label: 'Deutsch' },
]
