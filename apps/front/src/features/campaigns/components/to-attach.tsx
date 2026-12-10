import { useTranslation } from 'react-i18next'
import type { TargetedContact } from '../queries'

/** The API says which contacts wait to be attached: no campaign keeps them (ADR 0146). */
export const waitsToBeAttached = (contact: TargetedContact) => contact.tags.toAttach

/** Why a contact cannot be chosen: it waits to be attached to an organization. */
export function ToAttachReason() {
  const { t } = useTranslation()

  return <span className="text-muted-foreground text-xs">{t('campaigns.toAttach.reason')}</span>
}

/** How many contacts to attach a search leaves out, said only when it leaves some out. */
export function ToAttachLeftOut({ count }: { count: number }) {
  const { t } = useTranslation()

  return (
    count > 0 && <p className="text-muted-foreground text-sm">{t('campaigns.toAttach.leftOut', { count })}</p>
  )
}
