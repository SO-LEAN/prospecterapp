import { CalendarPlus } from 'lucide-react'
import { useContext, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ExchangeWithSomeone } from '@/features/exchanges/components/exchange-with-someone'
import { InterlocutorSearch } from '@/features/organizations/components/interlocutor-search'
import { KeysCardContext, useActiveCard } from '@/shared/hooks/use-active-card'
import {
  type KeyShortcut,
  keyNamed,
  readsAPageKey,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { Button } from '@/shared/ui/button'
import { KeyTooltip } from '@/shared/ui/key-tooltip'

const PLAN = 'P'

export const PLANNING_SHORTCUTS: readonly KeyShortcut[] = [{ keys: [PLAN], does: 'plan' }]

function planningOf(event: KeyboardEvent): true | undefined {
  return (readsAPageKey(event) && keyNamed(event.key) === PLAN) || undefined
}

export function PlanAnExchange() {
  const { t } = useTranslation()
  const [planning, setPlanning] = useState(false)
  useKeysReadBy(planningOf, () => setPlanning(true))
  useShortcutsShown(PLANNING_SHORTCUTS)
  const { isActive } = useActiveCard(useContext(KeysCardContext))
  const label = t('exchanges.plan')

  return (
    <>
      <KeyTooltip shortcut={PLAN} label={label} acts={isActive}>
        <Button variant="outline" size="sm" onClick={() => setPlanning(true)}>
          <CalendarPlus aria-hidden />
          {label}
        </Button>
      </KeyTooltip>
      <ExchangeWithSomeone
        gesture={planning ? 'plan' : null}
        onClose={() => setPlanning(false)}
        interlocutorSearch={(onChoose) => <InterlocutorSearch onChoose={onChoose} />}
      />
    </>
  )
}
