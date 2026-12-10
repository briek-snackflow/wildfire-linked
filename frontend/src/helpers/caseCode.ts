// Het nummer van een brand en haar code horen samen: 42 is WF000042.
// De code staat in de URL van de brandpagina (/brand/WF000042), het nummer in de API (/fire-cases/42).
export function caseCode(id: number): string {
  return `WF${String(id).padStart(6, '0')}`
}

export function caseNumber(code: string): number {
  return Number(code.replace(/^WF/, ''))
}
