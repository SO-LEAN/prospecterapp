import type { UseFormRegisterReturn } from 'react-hook-form'
import { useTranslation } from 'react-i18next'

export function RedactedField(checkbox: UseFormRegisterReturn) {
  const { t } = useTranslation()

  return (
    <label className="flex items-center gap-2 text-sm">
      <input type="checkbox" className="size-4 accent-primary" {...checkbox} />
      {t('exchanges.redacted')}
    </label>
  )
}
