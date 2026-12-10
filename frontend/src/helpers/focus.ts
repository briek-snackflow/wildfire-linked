export function focusPageHeading(): void {
  const heading = document.querySelector<HTMLElement>('main h1')

  if (heading) {
    heading.tabIndex = -1
    heading.focus()
  } else {
    document.querySelector<HTMLElement>('main')?.focus()
  }
}

export function focusById(id: string): void {
  document.getElementById(id)?.focus()
}
