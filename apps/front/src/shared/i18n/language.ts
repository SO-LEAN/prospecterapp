import i18next from 'i18next'
import { useTranslation } from 'react-i18next'

export const LANGUAGES = ['en', 'fr'] as const

export type Language = (typeof LANGUAGES)[number]

const FRENCH_SUBTAG = /^fr(?:-|$)/i

/** fr, fr-FR, fr-BE, fr-CA… read French; any other language reads English. */
export function languageOfTheBrowser(browser: string): Language {
  return FRENCH_SUBTAG.test(browser) ? 'fr' : 'en'
}

const REMEMBERED = 'prospecter-language'

const isALanguage = (value: string | null): value is Language =>
  LANGUAGES.some((language) => language === value)

/** The language last remembered in this browser, or else the browser's own. */
export function startingLanguage(browser: string): Language {
  const remembered = localStorage.getItem(REMEMBERED)

  return isALanguage(remembered) ? remembered : languageOfTheBrowser(browser)
}

export function rememberLanguage(language: Language): void {
  localStorage.setItem(REMEMBERED, language)
  applyLanguage(language)
}

export function applyLanguage(language: Language): void {
  void i18next.changeLanguage(language)
  document.documentElement.lang = language
}

const LOCALES: Record<Language, string> = { en: 'en-US', fr: 'fr-FR' }

export const currentLanguage = (): Language => (isALanguage(i18next.language) ? i18next.language : 'en')

/** The current language, for a component to render again when it changes. */
export function useLanguage(): Language {
  const { i18n } = useTranslation()

  return isALanguage(i18n.language) ? i18n.language : 'en'
}

/** en-US or fr-FR: what Intl writes dates and numbers in. */
export const currentLocale = (): string => LOCALES[currentLanguage()]

const localizedByLocale = new Map<string, unknown>()

/** Built once per locale: an Intl formatter is costly to build. */
export function localized<Formatter>(name: string, build: (locale: string) => Formatter): Formatter {
  const locale = currentLocale()
  const key = `${locale} ${name}`
  if (!localizedByLocale.has(key)) localizedByLocale.set(key, build(locale))
  return localizedByLocale.get(key) as Formatter
}
