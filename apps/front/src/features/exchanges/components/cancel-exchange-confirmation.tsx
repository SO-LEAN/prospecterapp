import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Confirmation } from '@/shared/ui/confirmation'
import type { Canceller } from '../queries'

/** Who called it off, when the prospector wants to say so. */
const CANCELLERS: readonly Canceller[] = ['prospector', 'contact']
const NOT_SAID = ''
const CANCELLER_CHOICES: readonly (Canceller | typeof NOT_SAID)[] = [NOT_SAID, ...CANCELLERS]

type Props = {
  open: boolean
  onOpenChange: (open: boolean) => void
  /** Cancels the exchange, saying who called it off, or null when the prospector does not say. */
  onConfirm: (canceller: Canceller | null) => void
}

/** Asks before cancelling an exchange, and who called it off, which the prospector may leave unsaid. */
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
