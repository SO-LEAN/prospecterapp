import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { cn } from '@/shared/lib/utils'
import { Badge } from './badge'

type Holder = components['schemas']['HolderResource']

/** Only the holder deals with the contact until they attach them, so the mark warns before a gesture is refused (ADR 0146). */
export function HeldByMark({ heldBy, className }: { heldBy: Holder; className?: string }) {
  const { t } = useTranslation()
  const name =
    [heldBy.name.firstName, heldBy.name.lastName].filter(Boolean).join(' ') ||
    heldBy.email ||
    t('common.anotherMember')

  return (
    <Badge
      variant="outline"
      title={t('common.heldByExplained')}
      className={cn('font-normal text-muted-foreground', className)}
    >
      {t('common.heldBy', { name })}
    </Badge>
  )
}
