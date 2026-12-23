import { ShieldAlert } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'

type Props = {
  text: string
  flagged: boolean
  /** The text may hold the forgotten contact's personal data until it is redacted (ADR 0079). */
  toRedact: boolean
  className?: string
}

export function ExchangeText({ text, flagged, toRedact, className }: Props) {
  const { t } = useTranslation()

  if (!flagged && !toRedact) {
    return <p className={className}>{text}</p>
  }

  return (
    <PersonalDataWarning warning={toRedact ? t('exchanges.toRedact') : t('exchanges.mayHoldPersonalData')}>
      <p className={cn('text-foreground', className)}>{text}</p>
    </PersonalDataWarning>
  )
}

export function PersonalDataWarning({ warning, children }: { warning: string; children?: ReactNode }) {
  return (
    <div className="mt-1 rounded-md bg-warning/15 px-2 py-1">
      <p className="flex items-center gap-1 font-medium text-xs">
        <ShieldAlert aria-hidden className="size-3.5 shrink-0 text-warning" />
        {warning}
      </p>
      {children}
    </div>
  )
}
