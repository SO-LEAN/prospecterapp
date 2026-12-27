import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Confirmation } from '@/shared/ui/confirmation'
import type { Canceller } from '../queries'

const CANCELLERS: readonly Canceller[] = ['prospector', 'contact']
const NOT_SAID = ''
const CANCELLER_CHOICES: readonly (Canceller | typeof NOT_SAID)[] = [NOT_SAID, ...CANCELLERS]

type Props = {
  open: boolean
  onOpenChange: (open: boolean) => void
  onConfirm: (canceller: Canceller | null) => void
}

export function CancelExchangeConfirmation({ open, onOpenChange, onConfirm }: Props) {
  const { t } = useTranslation()
  const [canceller, setCanceller] = useState<Canceller | typeof NOT_SAID>(NOT_SAID)

  return (
    <Confirmation
      open={open}
      onOpenChange={onOpenChange}
      title={t('exchanges.handling.cancelTitle')}
      description={t('exchanges.handling.cancelDescription')}
      keep={t('exchanges.handling.keep')}
      confirm={t('exchanges.handling.cancelConfirm')}
      onConfirm={() => onConfirm(canceller || null)}
    >
      <fieldset className="space-y-2 text-sm">
        <legend className="font-medium">{t('exchanges.handling.canceller')}</legend>
        {CANCELLER_CHOICES.map((value) => (
          <label key={value} className="flex items-center gap-2">
            <input
              type="radio"
              name="canceller"
              className="size-4 accent-primary"
              checked={canceller === value}
              onChange={() => setCanceller(value)}
            />
            {value === NOT_SAID
              ? t('exchanges.handling.notSaid')
              : t(`exchanges.handling.cancellers.${value}`)}
          </label>
        ))}
      </fieldset>
    </Confirmation>
  )
}
