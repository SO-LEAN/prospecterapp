import { useQuery } from '@tanstack/react-query'
import { Circle, CircleCheck } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { api } from '@/shared/api/client'
import { formatCalendarDay, formatClockTime } from '@/shared/lib/format'
import { memberName } from '@/shared/lib/member-name'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { LATE_EDGE } from '@/shared/ui/event/family'
import { LateMarker } from '@/shared/ui/event/markers'
import { SHOWN_ON_HOVER } from '@/shared/ui/shown-on-hover'
import { dayOf, isOverdue } from '../due'
import type { ToDo } from '../queries'
import { useToggle } from '../use-toggle'
import { FoldsOnceTicked } from './folds-once-ticked'
import { ReviseToDoDialog } from './revise-to-do-dialog'
import { EraseMenu } from './to-do-line'

type Props = {
  toDo: ToDo
  /** Called once the to-do is ticked off. */
  onTickedOff?: () => void
  /** Leaves out its contact, on the contact's own card. */
  withoutItsContact?: boolean
}

const nameOf = ({ name }: NonNullable<ToDo['contact']>) =>
  [name.firstName, name.lastName].filter(Boolean).join(' ')

/**
 * The name of the member who holds the to-do, unless it is mine: the account shows its members by their names, as I am
 * shown. Until my account is read, the line names whoever holds it.
 */
function useAnotherHolder(toDo: ToDo): string | null {
  const { data: myName } = useQuery({
    ...api.queryOptions('get', '/api/me'),
    staleTime: Number.POSITIVE_INFINITY,
    select: (account): string => memberName({ name: account.name, email: account.contactDetails.email }),
  })
  const holder = memberName(toDo.heldBy)

  return holder === myName ? null : holder
}

/**
 * One to-do in a record's feed, read like an exchange's line: its amber tile, which is its box, its day in bold and its
 * hour below it, its text as its title, then a grey line naming its contact and, when it is not me, the member who
 * holds it.
 */
export function ToDoInTheFeed({ toDo, onTickedOff, withoutItsContact = false }: Props) {
  const { t } = useTranslation()
  const toggle = useToggle(toDo, { onTickedOff, undoable: true })
  const holder = useAnotherHolder(toDo)
  const now = new Date()
  const late = isOverdue(toDo, now)
  const details = [
    !withoutItsContact && toDo.contact && nameOf(toDo.contact),
    holder && t('toDos.heldByAnother', { name: holder }),
  ].filter(Boolean)

  return (
    <FoldsOnceTicked folded={toggle.checked && !toDo.doneAt}>
      <div
        data-to-do
        data-late={late ? '' : undefined}
        className="group/line relative flex flex-wrap items-start gap-x-3 gap-y-2 rounded-row px-2 py-2 transition-colors hover:bg-accent"
      >
        <span className="relative grid size-6.5 shrink-0 place-items-center">
          <input
            type="checkbox"
            data-tile
            className={cn(
              'peer size-6.5 appearance-none rounded-md border border-event-todo bg-event-todo-soft checked:bg-event-todo',
              late && LATE_EDGE,
            )}
            {...toggle}
          />
          <Circle
            aria-hidden
            className="pointer-events-none absolute size-3.5 text-event-todo peer-checked:hidden"
          />
          <CircleCheck
            aria-hidden
            className="pointer-events-none absolute hidden size-3.5 text-primary-foreground peer-checked:block"
          />
        </span>
        <Due toDo={toDo} />
        <div className="min-w-0 flex-1">
          <p className="flex flex-wrap items-center gap-1.5">
            <span
              className={cn(
                'break-words font-medium',
                toggle.checked && 'text-muted-foreground line-through',
              )}
            >
              {toDo.text}
            </span>
            {late ? <LateMarker /> : isDueToday(toDo, now) && <DueToday />}
          </p>
          {details.length > 0 && (
            <p className="truncate text-muted-foreground text-sm">{details.join(' · ')}</p>
          )}
        </div>
        <Gestures toDo={toDo} />
      </div>
    </FoldsOnceTicked>
  )
}

/** « Reporter », which opens its revision, then its menu, each as its links allow, on hover and on keyboard focus. */
function Gestures({ toDo }: { toDo: ToDo }) {
  const { t } = useTranslation()
  const [postponing, setPostponing] = useState(false)

  return (
    <div className={cn('ms-auto flex items-center gap-2', SHOWN_ON_HOVER)}>
      {toDo._links.revise && (
        <>
          <Button variant="outline" size="sm" onClick={() => setPostponing(true)}>
            {t('toDos.postpone')}
          </Button>
          <ReviseToDoDialog toDo={toDo} open={postponing} onOpenChange={setPostponing} />
        </>
      )}
      {toDo._links.erase && <EraseMenu toDo={toDo} />}
    </div>
  )
}

/** Still to do, and due on the day it is read. */
const isDueToday = (toDo: ToDo, now: Date) => !toDo.doneAt && toDo.dueOn === dayOf(now)

/** « aujourd’hui », in an amber badge. */
function DueToday() {
  const { t } = useTranslation()

  return (
    <Badge variant="outline" className="border-event-todo/40 bg-event-todo-soft text-foreground">
      {t('toDos.dueToday')}
    </Badge>
  )
}

/** Its day in bold, and its hour below it when it has one. */
function Due({ toDo }: { toDo: ToDo }) {
  return (
    <p className="w-24 shrink-0 text-sm">
      <span className="block font-semibold">{formatCalendarDay(toDo.dueOn)}</span>{' '}
      {toDo.dueAt && (
        <span className="block text-muted-foreground text-xs">{formatClockTime(toDo.dueAt)}</span>
      )}
    </p>
  )
}
