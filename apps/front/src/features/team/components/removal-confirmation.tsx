import { useQuery } from '@tanstack/react-query'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Confirmation } from '@/shared/ui/confirmation'
import { useRemoveMember } from '../mutations'
import { memberRemovalQuery } from '../queries'

type Props = {
  /** The member's id, which names their removal. */
  member: string
  /** The member's link that removes them. */
  link: Link
  /** The member's name, as their row shows it. */
  name: string
  open: boolean
  onClose: () => void
}

/**
 * Asks to confirm a member's removal. It first tells what the member still has in progress, to handle before: nothing
 * is cancelled for them. Then it says what the removal does.
 */
export function RemovalConfirmation({ member, link, name, open, onClose }: Props) {
  const { t } = useTranslation()
  const remove = useRemoveMember()

  return (
    <Confirmation
      open={open}
      onOpenChange={(opened) => !opened && onClose()}
      title={t('settings.team.removal.title', { name })}
      description={t('settings.team.removal.description')}
      keep={t('settings.team.removal.keep')}
      confirm={t('settings.team.removal.confirm')}
      onConfirm={() => remove.mutate({ link })}
    >
      {open && <WorkInProgress member={member} name={name} />}
    </Confirmation>
  )
}

function WorkInProgress({ member, name }: { member: string; name: string }) {
  const { t } = useTranslation()
  const { data } = useQuery(memberRemovalQuery(member))

  if (data === undefined) {
    return <p className="text-sm text-muted-foreground">{t('settings.team.removal.reading')}</p>
  }

  const work = [
    data.upcomingExchanges > 0 && t('settings.team.removal.exchanges', { count: data.upcomingExchanges }),
    data.openToDos > 0 && t('settings.team.removal.toDos', { count: data.openToDos }),
  ].filter(Boolean)

  return work.length === 0 ? (
    <p className="text-sm">{t('settings.team.removal.nothingInProgress', { name })}</p>
  ) : (
    <p className="text-sm font-medium">
      {t('settings.team.removal.inProgress', { name, work: work.join(t('settings.team.removal.and')) })}
    </p>
  )
}
