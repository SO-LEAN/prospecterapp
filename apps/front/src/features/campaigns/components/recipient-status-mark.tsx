import { Ban, Check, type LucideIcon, Minus, X } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { Badge } from '@/shared/ui/badge'
import type { Recipient } from '../queries'

type Marked = Exclude<Recipient['status'], 'pending'> | 'missed'

const MARKS: Record<Marked, { icon: LucideIcon; tint: string }> = {
  processed: { icon: Check, tint: 'bg-success/10 text-success' },
  missed: { icon: X, tint: 'bg-secondary text-secondary-foreground' },
  dismissed: { icon: Ban, tint: 'bg-transparent text-muted-foreground' },
  erased: { icon: Minus, tint: 'bg-transparent text-muted-foreground' },
}

/**
 * Where the team stands with a campaign's recipient, kept calm: a recipient still to handle, the default state,
 * has no badge. Only a remarkable state shows one, with an icon so that its tint never says it alone.
 */
export function RecipientStatusMark({ status, missed }: Pick<Recipient, 'status' | 'missed'>) {
  const { t } = useTranslation()

  if (status === 'pending') {
    return null
  }

  const marked: Marked = missed ? 'missed' : status
  const { icon: Icon, tint } = MARKS[marked]

  return (
    <Badge variant="secondary" className={tint}>
      <Icon aria-hidden />
      {marked === 'missed' ? t('campaigns.recipients.missed') : t(`campaigns.recipients.status.${marked}`)}
    </Badge>
  )
}
