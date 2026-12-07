import { CalendarPlus, CircleCheck } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import type { ProspectPlace } from '../prospect-holidays'
import { type Channel, type ExchangeFacts, isAgreedUpon, type PlannedExchangeInput } from '../queries'
import type { Interlocutors } from './note-form'
import { NoteForm } from './note-form'
import { PlanForm } from './plan-form'

type Props = {
  /** The previous exchange's channel, proposed again for the follow-up. */
  channel: Channel
  plan: (exchange: PlannedExchangeInput) => Promise<unknown>
  /** Tells that the member chose to plan what follows, so that its window takes its title. */
  onPlanning?: () => void
  onDone: () => void
  /** Where the prospect is, whose school zones may be on holiday on the day planned. */
  prospectPlaces?: readonly ProspectPlace[]
}

/** Right after an exchange, plans what follows with the same interlocutor. One click skips it. */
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

/** Plans what follows, its channel proposed again when it can be planned. */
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

/** A to-do's form, which calls `onDone` once the to-do is noted or the member gives up. */
export type ToDoForm = (onDone: () => void) => ReactNode

/**
 * The form of a to-do for whoever the exchange was with: the person, or null for the organization itself or on a
 * contact's card. The page gives it, since a feature never imports another. It is absent when no to-do can be noted
 * for them.
 */
export type ToDoFor = (personId: string | null) => ToDoForm | undefined

/** The logged exchange and who it was with: the person, null for the organization itself or on a contact's card. */
type Noted = { channel: Channel; personId: string | null }

type NoteProps = {
  /** Who the exchange is with when there is nobody to choose. */
  name: string
  /** Logs the exchange, then attaches its files. */
  note: (facts: ExchangeFacts, personId: string | null, files: File[]) => Promise<unknown>
  /** Plans with the same interlocutor. It is absent when planning is not offered. */
  plan?: (exchange: PlannedExchangeInput, personId: string | null) => Promise<unknown>
  toDoFor?: ToDoFor
  interlocutors?: Interlocutors
  /** The person a gesture led to, null for the organization itself. */
  personId?: string | null
  onPlanning?: () => void
  onAddingAToDo?: () => void
  close: () => void
  prospectPlaces?: readonly ProspectPlace[]
}

/** Logs an exchange, then asks « Et ensuite ? »: plan what follows, add a to-do, or nothing, as they are offered. */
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
    <NoteForm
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

/** What follows the exchange logged: each choice is a second gesture, with its own command. */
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
