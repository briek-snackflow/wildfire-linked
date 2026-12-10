import { describe, expect, it } from 'vitest'
import { STATUS_OPTIONS } from '@/constants/filters'
import {
  daysSince,
  isWebLink,
  localLabel,
  openStreetMapUrl,
  optionLabel,
  toDecimal,
  toDms,
} from '../fireDetail'

describe('fireDetail helpers', () => {
  it('takes the label in the chosen language', () => {
    const item = { label_nl: 'Heide', label_fr: 'Lande', label_de: 'Heide', label_en: 'Heath' }

    expect(localLabel(item, 'fr')).toBe('Lande')
  })

  it('gives the label of an option, or Onbekend', () => {
    expect(optionLabel(STATUS_OPTIONS, 'complete')).toBe('Geblust')
    expect(optionLabel(STATUS_OPTIONS, null)).toBe('Onbekend')
    expect(optionLabel(STATUS_OPTIONS, undefined, '-')).toBe('-')
  })

  it('counts the days since a fire, never below zero', () => {
    const today = new Date('2026-11-18T12:00:00Z')

    expect(daysSince('2026-05-11T14:20:00Z', today)).toBe(190)
    expect(daysSince('2027-01-01T00:00:00Z', today)).toBe(0)
  })

  it('writes coordinates as decimals and as degrees, minutes and seconds', () => {
    expect(toDecimal([4.811351, 50.951295])).toBe('50.951295, 4.811351')
    expect(toDms([4.811351, 50.951295])).toBe('50°57′04.7″N 4°48′40.9″O')
    expect(toDms([-1.5, -2.25])).toBe('2°15′00.0″Z 1°30′00.0″W')
  })

  it('links to the spot on OpenStreetMap', () => {
    expect(openStreetMapUrl([4.8, 50.9])).toBe(
      'https://www.openstreetmap.org/?mlat=50.9&mlon=4.8#map=16/50.9/4.8',
    )
  })

  it('only trusts real web links', () => {
    expect(isWebLink('https://example.be')).toBe(true)
    expect(isWebLink('javascript:alert(1)')).toBe(false)
    expect(isWebLink(null)).toBe(false)
  })
})
