import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { cn } from '@/shared/lib/utils'
import { Badge } from './badge'

type Holder = components['schemas']['HolderResource']

/**
 * « À rattacher · détenu par Camille Martin » on a contact to attach that a colleague holds. Only that colleague deals
 * with the contact until they attach them (ADR 0146), so the mark warns before a gesture is refused. A colleague
 * without a name is named by their email, and a colleague no longer known as « un autre membre ».
 */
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
