import { beforeEach, describe, expect, it } from 'vitest'
import { applyLanguage } from '@/shared/i18n/language'
import { countryCodeOf, countryName, frequentCountries, otherCountries } from './countries'

const listed = () => [...frequentCountries(), ...otherCountries()]
const names = (countries: { name: string }[]) => countries.map((country) => country.name)

describe('the countries of the list', () => {
  it('are the 249 countries of ISO 3166-1, each listed once', () => {
    expect(new Set(listed().map((country) => country.code)).size).toBe(249)
    expect(listed()).toHaveLength(249)
  })

  it('never show a name twice', () => {
    expect(new Set(names(listed())).size).toBe(listed().length)
  })

  it('leave out the codes withdrawn from the standard or outside it', () => {
    const codes = listed().map((country) => country.code)
    for (const code of ['FX', 'DD', 'UK', 'SU', 'YU', 'CS', 'ZR', 'AN', 'XK', 'IC', 'EU']) {
      expect(codes).not.toContain(code)
    }
  })

  it('show France first, among the frequent ones only', () => {
    expect(frequentCountries()[0]).toEqual({ code: 'FR', name: 'France' })
    expect(names(otherCountries())).not.toContain('France')
  })

  it('sort the others by their French name', () => {
    const sorted = [...names(otherCountries())].sort((a, b) => a.localeCompare(b, 'fr'))
    expect(names(otherCountries())).toEqual(sorted)
  })
})

describe('countryName', () => {
  it('names a country kept by its code', () => {
    expect(countryName('FR')).toBe('France')
  })
})

describe('countryCodeOf', () => {
  it('finds a country by its French name', () => {
    expect(countryCodeOf('Allemagne')).toBe('DE')
  })

  it('finds it whatever its capitals, accents and surrounding spaces', () => {
    expect(countryCodeOf(' etats-unis ')).toBe('US')
  })

  it('takes a country written by its ISO code', () => {
    expect(countryCodeOf('be')).toBe('BE')
  })

  it('knows no country under a name the list lacks', () => {
    expect(countryCodeOf('Atlantide')).toBeNull()
  })
})

describe('the countries in English', () => {
  beforeEach(() => {
    applyLanguage('en')
  })

  it('are named in English', () => {
    expect(countryName('DE')).toBe('Germany')
  })

  it('list their English names', () => {
    expect(names(frequentCountries())).toContain('Germany')
  })

  it('sort the others by their English name', () => {
    const sorted = [...names(otherCountries())].sort((a, b) => a.localeCompare(b, 'en'))
    expect(names(otherCountries())).toEqual(sorted)
  })

  it('are found by their English name', () => {
    expect(countryCodeOf('united states')).toBe('US')
  })
})
