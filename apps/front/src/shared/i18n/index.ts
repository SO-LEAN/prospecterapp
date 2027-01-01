import i18next from 'i18next'
import { initReactI18next } from 'react-i18next'
import { de } from './de'
import { en } from './en'
import { fr } from './fr'
import { applyLanguage, startingLanguage } from './language'

export const resources = { en: { translation: en }, fr: { translation: fr } } as const

const language = startingLanguage(navigator.language)

void i18next.use(initReactI18next).init({
  lng: language,
  fallbackLng: 'en',
  resources,
  interpolation: { escapeValue: false },
})
i18next.services.formatter?.add('de', de)
applyLanguage(language)

export const i18n = i18next

export const countryNames = new Intl.DisplayNames(['fr'], { type: 'region' })

declare module 'i18next' {
  interface CustomTypeOptions {
    defaultNS: 'translation'
    resources: (typeof resources)['en']
    interpolationFormatTypeMap: { de: string }
  }
}
