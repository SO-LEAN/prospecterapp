import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Confirmation } from '@/shared/ui/confirmation'
import { useResetSecondFactor } from '../mutations'

type Props = {
  /** The member's link that resets their second factor. */
  link: Link
  /** The member's name, as their row shows it. */
  name: string
  open: boolean
  onClose: () => void
}

/** Asks to confirm the reset of the second factor a member lost, and says what the member does next. */
export function SecondFactorResetConfirmation({ link, name, open, onClose }: Props) {
  const { t } = useTranslation()
  const reset = useResetSecondFactor(name)

  return (
    <Confirmation
      open={open}
      onOpenChange={(opened) => !opened && onClose()}
      title={t('settings.team.secondFactorReset.title', { name })}
      description={t('settings.team.secondFactorReset.description')}
      keep={t('settings.team.secondFactorReset.keep')}
      confirm={t('settings.team.secondFactorReset.confirm')}
      onConfirm={() => reset.mutate({ link })}
    />
  )
}
