import { CalendarPlus, CircleCheck } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import type { ProspectPlace } from '../prospect-holidays'
import { type Channel, type ExchangeFacts, isAgreedUpon, type PlannedExchangeInput } from '../queries'
import type { Interlocutors } from './log-form'
import { LogForm } from './log-form'
import { PlanForm } from './plan-form'

type Props = {
  channel: Channel
  plan: (exchange: PlannedExchangeInput) => Promise<unknown>
  onPlanning?: () => void
  onDone: () => void
  prospectPlaces?: readonly ProspectPlace[]
}

export function FollowUp({ channel, plan, onPlanning, onDone, prospectPlaces }: Props) {
  const { t } = useTranslation()
  const [planning, setPlanning] = useState(false)

  if (planning) {
    return (
      <PlanTheFollowUpForm channel={channel} plan={plan} onDone={onDone} prospectPlaces={prospectPlaces} />
    )
  }

  return (
    <div className="space-y-3">
      <p className="text-sm">{t('exchanges.followUp.question')}</p>
      <div className="flex flex-wrap justify-end gap-2">
        <Button type="button" variant="ghost" onClick={onDone}>
          {t('exchanges.followUp.later')}
        </Button>
        <Button
          type="button"
          onClick={() => {
            setPlanning(true)
            onPlanning?.()
          }}
        >
          <CalendarPlus aria-hidden /> {t('exchanges.followUp.plan')}
        </Button>
      </div>
    </div>
  )
}

type PlanTheFollowUpProps = Pick<Props, 'channel' | 'plan' | 'onDone' | 'prospectPlaces'>

function PlanTheFollowUpForm({ channel, plan, onDone, prospectPlaces }: PlanTheFollowUpProps) {
  return (
    <PlanForm
      channel={isAgreedUpon(channel) ? channel : undefined}
      prospectPlaces={prospectPlaces}
      onCancel={onDone}
      onSubmit={async (exchange) => {
        await plan(exchange)
        onDone()
      }}
    />
  )
}

export type ToDoForm = (onDone: () => void) => ReactNode

/**
 * `personId` is null for the organization itself or on a contact's card. The form comes from outside, since a feature
 * never imports another.
 */
export type ToDoFor = (personId: string | null) => ToDoForm | undefined

type Noted = { channel: Channel; personId: string | null }

type NoteProps = {
  name: string
  note: (facts: ExchangeFacts, personId: string | null, files: File[]) => Promise<unknown>
  plan?: (exchange: PlannedExchangeInput, personId: string | null) => Promise<unknown>
  toDoFor?: ToDoFor
  interlocutors?: Interlocutors
  personId?: string | null
  onPlanning?: () => void
  onAddingAToDo?: () => void
  close: () => void
  prospectPlaces?: readonly ProspectPlace[]
}

export function NoteThenFollowUp({
  name,
  note,
  plan,
  toDoFor,
  interlocutors,
  personId,
  onPlanning,
  onAddingAToDo,
  close,
  prospectPlaces,
}: NoteProps) {
  const [noted, setNoted] = useState<Noted | null>(null)

  if (noted) {
    return (
      <AndThen
        channel={noted.channel}
        plan={plan && ((exchange) => plan(exchange, noted.personId))}
        toDo={toDoFor?.(noted.personId)}
        onPlanning={onPlanning}
        onAddingAToDo={onAddingAToDo}
        onDone={close}
        prospectPlaces={prospectPlaces}
      />
    )
  }

  return (
    <LogForm
      name={name}
      interlocutors={interlocutors}
      personId={personId}
      onCancel={close}
      onSubmit={async (facts, chosen, files) => {
        await note(facts, chosen, files)
        if (plan || toDoFor?.(chosen)) {
          setNoted({ channel: facts.channel, personId: chosen })
        } else {
          close()
        }
      }}
    />
  )
}

type AndThenProps = {
  channel: Channel
  plan?: (exchange: PlannedExchangeInput) => Promise<unknown>
  toDo?: ToDoForm
  onPlanning?: () => void
  onAddingAToDo?: () => void
  onDone: () => void
  prospectPlaces?: readonly ProspectPlace[]
}

function AndThen({ channel, plan, toDo, onPlanning, onAddingAToDo, onDone, prospectPlaces }: AndThenProps) {
  const { t } = useTranslation()
  const [next, setNext] = useState<'planning' | 'addingAToDo' | null>(null)

  if (next === 'planning' && plan) {
    return (
      <PlanTheFollowUpForm channel={channel} plan={plan} onDone={onDone} prospectPlaces={prospectPlaces} />
    )
  }
  if (next === 'addingAToDo' && toDo) {
    return toDo(onDone)
  }

  return (
    <div className="space-y-3">
      <p className="text-sm">
        <span className="font-medium">{t('exchanges.andThen.question')}</span>{' '}
        <span className="text-muted-foreground">{t('exchanges.andThen.hint')}</span>
      </p>
      <div className="flex flex-wrap justify-end gap-2">
        <Button type="button" variant="ghost" onClick={onDone}>
          {t('exchanges.andThen.nothing')}
        </Button>
        {toDo && (
          <Button
            type="button"
            variant="outline"
            onClick={() => {
              setNext('addingAToDo')
              onAddingAToDo?.()
            }}
          >
            <CircleCheck aria-hidden /> {t('exchanges.andThen.addAToDo')}
          </Button>
        )}
        {plan && (
          <Button
            type="button"
            onClick={() => {
              setNext('planning')
              onPlanning?.()
            }}
          >
            <CalendarPlus aria-hidden /> {t('exchanges.followUp.plan')}
          </Button>
        )}
      </div>
    </div>
  )
}
