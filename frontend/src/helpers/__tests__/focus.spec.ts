import { describe, it, expect } from 'vitest'
import { focusById, focusPageHeading } from '../focus'

describe('focus helpers', () => {
  it('moves the focus to the heading of the page', () => {
    document.body.innerHTML = '<main><h1>Titel</h1></main>'

    focusPageHeading()

    expect(document.activeElement?.textContent).toBe('Titel')
  })

  it('falls back to main when there is no heading', () => {
    document.body.innerHTML = '<main tabindex="-1"><p>Tekst</p></main>'

    focusPageHeading()

    expect(document.activeElement?.tagName).toBe('MAIN')
  })

  it('moves the focus to an element by its id', () => {
    document.body.innerHTML = '<button id="keuze">Kies</button>'

    focusById('keuze')

    expect(document.activeElement?.id).toBe('keuze')
  })
})
