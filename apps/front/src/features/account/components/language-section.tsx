import { useTranslation } from 'react-i18next'
import { LANGUAGES, type Language, useLanguage } from '@/shared/i18n/language'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import { Field } from '@/shared/ui/form/field'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { type Account, useChangeMyLanguage } from '../mutations'

const isALanguage = (value: string): value is Language => LANGUAGES.some((language) => language === value)

/** Each language is named in its own words, so that a member who reads only one of them finds it. */
export function LanguageSection({ account }: { account: Account }) {
  const { t } = useTranslation()
  const language = useLanguage()
  const changeMyLanguage = useChangeMyLanguage()
  const link = account._links.changeMyLanguage

  if (!link) return null

  const choose = (chosen: string) => {
    if (isALanguage(chosen)) changeMyLanguage.mutate({ link, body: { language: chosen } })
  }

  return (
    <Card>
      <CardHeader>
        <CardTitle>{t('settings.language.title')}</CardTitle>
        <CardDescription>{t('settings.language.description')}</CardDescription>
      </CardHeader>
      <CardContent>
        <Field label={t('settings.language.label')} className="max-w-60">
          <LanguageSelect language={language} disabled={changeMyLanguage.isPending} onChange={choose} />
        </Field>
      </CardContent>
    </Card>
  )
}

type SelectProps = { id?: string; language: Language; disabled: boolean; onChange: (chosen: string) => void }

function LanguageSelect({ id, language, disabled, onChange }: SelectProps) {
  const { t } = useTranslation()

  return (
    <Select value={language} disabled={disabled} onValueChange={onChange}>
      <SelectTrigger id={id} className="w-full">
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {LANGUAGES.map((each) => (
          <SelectItem key={each} value={each}>
            {t(`settings.language.names.${each}`)}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}
