import { CalendarPlus } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { ExchangeWithSomeone } from '@/features/exchanges/components/exchange-with-someone'
import { InterlocutorSearch } from '@/features/organizations/components/interlocutor-search'
import {
  type KeyShortcut,
  keyNamed,
  readsAPageKey,
  useKeysReadBy,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { Button } from '@/shared/ui/button'
import { Kbd } from '@/shared/ui/kbd'

const PLAN = 'P'

/** « Planifier »'s key, as the help lists it. */
export const PLANNING_SHORTCUTS: readonly KeyShortcut[] = [{ keys: [PLAN], does: 'plan' }]

/** Reads P, whatever its case, when the page may read it (`readsAPageKey`). */
function planningOf(event: KeyboardEvent): true | undefined {
  return (readsAPageKey(event) && keyNamed(event.key) === PLAN) || undefined
}

/**
 * « Planifier », or its key P, which plans an exchange with the contact or the organization the member chooses first,
 * as « Nouveau » does.
 */
export function PlanAnExchange() {
  const { t } = useTranslation()
  const [planning, setPlanning] = useState(false)
  useKeysReadBy(planningOf, () => setPlanning(true))
  useShortcutsShown(PLANNING_SHORTCUTS)

  return (
    <>
      <Button variant="outline" size="sm" aria-keyshortcuts={PLAN} onClick={() => setPlanning(true)}>
        <CalendarPlus aria-hidden />
        {t('exchanges.plan')} <Kbd>{PLAN}</Kbd>
      </Button>
      <ExchangeWithSomeone
        gesture={planning ? 'plan' : null}
        onClose={() => setPlanning(false)}
        interlocutorSearch={(onChoose) => <InterlocutorSearch onChoose={onChoose} />}
      />
    </>
  )
}
