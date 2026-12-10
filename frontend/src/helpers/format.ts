const LOCALE = 'nl-BE'

export function formatDate(iso: string): string {
  return new Date(iso).toLocaleDateString(LOCALE, { dateStyle: 'medium' })
}

export function formatArea(hectare: number): string {
  return `${hectare.toLocaleString(LOCALE)} ha`
}
