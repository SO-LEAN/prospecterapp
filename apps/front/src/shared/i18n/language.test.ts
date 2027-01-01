import { describe, expect, it } from 'vitest'
import { i18n } from './index'
import { applyLanguage, languageOfTheBrowser, rememberLanguage, startingLanguage } from './language'

describe('the language of the browser', () => {
  it.each(['fr', 'fr-FR', 'fr-BE', 'fr-CA', 'FR-ch'])('reads French from %s', (browser) => {
    expect(languageOfTheBrowser(browser)).toBe('fr')
  })

  it.each(['en-US', 'en', 'de-DE', 'frr', ''])('reads English from any other language: %s', (browser) => {
    expect(languageOfTheBrowser(browser)).toBe('en')
  })
})

describe('the language the app starts in', () => {
  it.each([
    ['fr-BE', 'fr'],
    ['en-GB', 'en'],
  ])('is the browser’s while none is remembered: %s', (browser, language) => {
    expect(startingLanguage(browser)).toBe(language)
  })

  it('is the one last remembered, whatever the browser’s', () => {
    rememberLanguage('en')

    expect(startingLanguage('fr-FR')).toBe('en')
  })

  it('is the browser’s when what the browser keeps is no language', () => {
    localStorage.setItem('prospecter-language', 'de')

    expect(startingLanguage('fr-FR')).toBe('fr')
  })
})

describe('a language applied', () => {
  it('words the labels and marks the page in it', () => {
    applyLanguage('en')

    expect(i18n.t('nav.today')).toBe('Today')
    expect(document.documentElement.lang).toBe('en')
  })
})

describe('a language remembered', () => {
  it('is applied at once', () => {
    rememberLanguage('en')

    expect(i18n.t('nav.today')).toBe('Today')
  })
})
