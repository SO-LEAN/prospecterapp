import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { Confirmation } from '@/shared/ui/confirmation'
import { useResetSecondFactor } from '../mutations'

type Props = {
  link: Link
  name: string
  open: boolean
  onClose: () => void
}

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
