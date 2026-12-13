import { describe, it, expect } from 'vitest'
import {
  imageName,
  imagePage,
  municipalityFacts,
  thumbnail,
  type MunicipalityFacts,
} from '../wikidata'

const IMAGE = 'http://commons.wikimedia.org/wiki/Special:FilePath/Eksel%20-%20Sint-Trudokerk.jpg'

const facts: MunicipalityFacts = {
  uri: 'http://www.wikidata.org/entity/Q819164',
  municipality: 'Hechtel-Eksel',
  population: 12290,
  area_km2: 76.7,
  mayor: 'Jan Dalemans',
  website: 'https://www.hechtel-eksel.be',
  image: IMAGE,
}

describe('municipalityFacts', () => {
  it('writes the numbers the Belgian way and works out the density', () => {
    expect(municipalityFacts(facts)).toEqual([
      ['Inwoners', '12.290'],
      ['Oppervlakte', '76,7 km²'],
      ['Inwoners per km²', '160'],
      ['Burgemeester', 'Jan Dalemans'],
    ])
  })

  it('leaves out what Wikidata does not know', () => {
    expect(municipalityFacts({ ...facts, area_km2: null, mayor: null })).toEqual([
      ['Inwoners', '12.290'],
    ])
  })
})

describe('the photo from Wikimedia Commons', () => {
  it('asks a small version over https', () => {
    expect(thumbnail(IMAGE)).toBe(
      'https://commons.wikimedia.org/wiki/Special:FilePath/Eksel%20-%20Sint-Trudokerk.jpg?width=640',
    )
  })

  it('links to the page of the file, with the maker and the licence', () => {
    expect(imagePage(IMAGE)).toBe(
      'https://commons.wikimedia.org/wiki/File:Eksel%20-%20Sint-Trudokerk.jpg',
    )
  })

  it('makes a readable name for the alt text', () => {
    expect(imageName(IMAGE)).toBe('Eksel - Sint-Trudokerk')
    expect(imageName('http://commons.wikimedia.org/wiki/Special:FilePath/Kerk_van_Genk.JPG')).toBe(
      'Kerk van Genk',
    )
  })
})
