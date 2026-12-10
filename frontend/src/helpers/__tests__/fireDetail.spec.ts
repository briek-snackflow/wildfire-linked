import { describe, expect, it } from 'vitest'
import { CERTAINTY_OPTIONS } from '@/constants/filters'
import {
  daysSince,
  isWebLink,
  localLabel,
  openStreetMapUrl,
  optionLabel,
  perimeterLengthKm,
  photoUrl,
  precipitationHours,
  toDecimal,
  yesNoLabel,
  toDms,
  toIsoString,
  toLocalDateTime,
  windUnit,
} from '../fireDetail'

describe('fireDetail helpers', () => {
  it('takes the label in the chosen language', () => {
    const item = { label_nl: 'Heide', label_fr: 'Lande', label_de: 'Heide', label_en: 'Heath' }

    expect(localLabel(item, 'fr')).toBe('Lande')
  })

  it('gives the label of an option, or Onbekend', () => {
    expect(optionLabel(CERTAINTY_OPTIONS, 'certain')).toBe('Zeker')
    expect(optionLabel(CERTAINTY_OPTIONS, null)).toBe('Onbekend')
    expect(optionLabel(CERTAINTY_OPTIONS, undefined, '-')).toBe('-')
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

  it('measures the length of a perimeter in kilometres', () => {
    const square = {
      type: 'MultiPolygon' as const,
      coordinates: [
        [
          [
            [4, 50],
            [4.01, 50],
            [4.01, 50.01],
            [4, 50.01],
            [4, 50],
          ] as [number, number][],
        ],
      ],
    }

    expect(perimeterLengthKm(square)).toBeCloseTo(3.66, 1)
  })

  it('only trusts real web links', () => {
    expect(isWebLink('https://example.be')).toBe(true)
    expect(isWebLink('javascript:alert(1)')).toBe(false)
    expect(isWebLink(null)).toBe(false)
  })

  it('finds a photo in the public storage unless it is already a link', () => {
    expect(photoUrl('photos/a.jpg')).toBe('/storage/photos/a.jpg')
    expect(photoUrl('/storage/photos/a.jpg')).toBe('/storage/photos/a.jpg')
    expect(photoUrl('https://cdn.example.be/a.jpg')).toBe('https://cdn.example.be/a.jpg')
  })

  it('reads the WMO codes of the weather', () => {
    expect(precipitationHours(1)).toBe(6)
    expect(precipitationHours(5)).toBe(1)
    expect(precipitationHours(null)).toBeNull()
    expect(windUnit(1)).toBe('m/s')
    expect(windUnit(4)).toBe('knopen')
  })

  it('shows a moment in Belgian time and sends it back as UTC', () => {
    const local = toLocalDateTime('2026-05-11T14:20:00.000000Z')

    expect(local?.toString()).toBe('2026-05-11T16:20:00')
    expect(toIsoString(local)).toBe('2026-05-11T14:20:00.000Z')
    expect(toLocalDateTime(null)).toBeUndefined()
    expect(toIsoString(undefined)).toBeNull()
  })

  it('shows infrastructure damage as yes, no or unknown', () => {
    expect(yesNoLabel(true)).toBe('Ja')
    expect(yesNoLabel(false)).toBe('Nee')
    expect(yesNoLabel(null)).toBe('Onbekend')
    expect(yesNoLabel(undefined)).toBe('Onbekend')
  })
})
