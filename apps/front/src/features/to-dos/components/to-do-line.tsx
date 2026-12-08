import { CalendarClock, Check, CircleCheck, EllipsisVertical, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Confirmation } from '@/shared/ui/confirmation'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'
import { GestureColumns } from '@/shared/ui/gesture-columns'
import { GESTURES_COLUMN, LINE_COLUMNS, TITLE_COLUMN } from '@/shared/ui/line-columns'
import { KeyOfTheLine } from '@/shared/ui/line-keys'
import { useEraseToDo, useEraseToDoOnceItsToastCloses } from '../mutations'
import { contactNameOf, type ToDo } from '../queries'
import { useToggle } from '../use-toggle'
import { Due } from './due'
import { FoldsOnceTicked } from './folds-once-ticked'
import { ReviseToDoDialog } from './revise-to-do-dialog'

type Props = {
  toDo: ToDo
  /** How many days ago it was due, zero for a to-do due today, as « À traiter » reads it. */
  daysOverdue: number
  /** Called once the to-do is ticked off. */
  onTickedOff?: () => void
  /** Takes the line away while its erasing can be taken back, and returns the function that puts it back. */
  onLeave: () => () => void
}

/** A late to-do's stripe, drawn inside the line so that it shifts nothing. */
const LATE_STRIPE = 'shadow-[inset_4px_0_0_var(--color-warning)]'

/**
 * One to-do in « À traiter », in an exchange's columns: its pill, which is its box, when it is due and how many days
 * late it is, its text and for whom, then its gestures, each in its column. A late one has a stripe. Once the to-do is ticked
 * off, its text is struck through and the line folds away. Under reduced motion, the line only fades out. Its toast
 * offers to take the tick back. « Fait » ticks it off as its pill does. « Reporter » opens its revision, where a
 * shortcut sets its new day. « Supprimer » asks first. On a line that answers keys, they show their keys, F, R and Suppr,
 * which the queue handles. Its links decide which gestures it offers. A record's feed shows a to-do its own way
 * (`ToDoInTheFeed`).
 */
export function ToDoLine({ toDo, daysOverdue, onTickedOff, onLeave }: Props) {
  const toggle = useToggle(toDo, { onTickedOff, undoable: true })
  const [postponing, setPostponing] = useState(false)
  const ticked = toggle.checked
  const late = daysOverdue > 0

  return (
    <FoldsOnceTicked folded={ticked && !toDo.doneAt}>
      <div
        data-to-do
        data-late={late ? '' : undefined}
        className={cn(LINE_COLUMNS, 'rounded-row', late && LATE_STRIPE)}
      >
        <Pill toDo={toDo} toggle={toggle} />
        <Due toDo={toDo} daysOverdue={daysOverdue} />
        <div className={TITLE_COLUMN}>
          <p
            data-slot="line-title"
            className={cn('break-words font-medium text-sm', ticked && 'text-muted-foreground line-through')}
          >
            {toDo.text}
          </p>
          {toDo.contact && <p className="text-muted-foreground text-xs">{contactNameOf(toDo.contact)}</p>}
        </div>
        <div data-slot="line-gestures" className={GESTURES_COLUMN}>
          <ToDoGestures
            toDo={toDo}
            toggle={toggle}
            onPostpone={() => setPostponing(true)}
            onLeave={onLeave}
          />
        </div>
      </div>
      {toDo._links.revise && <ReviseToDoDialog toDo={toDo} open={postponing} onOpenChange={setPostponing} />}
    </FoldsOnceTicked>
  )
}

type Toggle = ReturnType<typeof useToggle>

/**
 * The to-do's pill, which is its box: a round box, empty while the to-do is open, which shows its tick on hover and on
 * focus. An exchange shows its square tile in its place.
 */
function Pill({ toDo, toggle }: { toDo: ToDo; toggle: Toggle }) {
  const { t } = useTranslation()

  return (
    <span className="relative grid size-6.5 shrink-0 place-items-center">
      <input
        type="checkbox"
        {...toggle}
        aria-label={toDo.doneAt ? toggle['aria-label'] : t('toDos.markAsDone', { text: toDo.text })}
        className="peer size-6.5 appearance-none rounded-full border-2 border-event-todo bg-card outline-none checked:bg-event-todo focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50"
      />
      <Check
        aria-hidden
        className="pointer-events-none absolute size-3.5 text-event-todo opacity-0 peer-checked:text-white peer-checked:opacity-100 peer-hover:opacity-100 peer-focus-visible:opacity-100"
      />
    </span>
  )
}

type GesturesProps = Pick<Props, 'toDo' | 'onLeave'> & { toggle: Toggle; onPostpone: () => void }

/**
 * The to-do's gestures in their columns, as its links allow: « Fait », « Reporter », an empty column where an exchange
 * offers « Manqué », then « Supprimer », which asks first, then erases the to-do once its toast closes.
 */
function ToDoGestures({ toDo, toggle, onPostpone, onLeave }: GesturesProps) {
  const { t } = useTranslation()
  const [confirming, setConfirming] = useState(false)
  const eraseOnceItsToastCloses = useEraseToDoOnceItsToastCloses()
  const askToErase = () => setConfirming(true)

  return (
    <>
      <GestureColumns
        label={t('toDos.menu', { text: toDo.text })}
        done={
          toDo._links.tickOff && (
            <KeyOfTheLine shortcut="F" label={t('toDos.markDone')}>
              <Button size="sm" disabled={toggle.disabled} onClick={toggle.onChange}>
                <CircleCheck aria-hidden /> {t('toDos.markDone')}
              </Button>
            </KeyOfTheLine>
          )
        }
        move={
          toDo._links.revise && {
            button: (
              <KeyOfTheLine shortcut="R" label={t('toDos.postpone')}>
                <Button variant="outline" size="sm" onClick={onPostpone}>
                  <CalendarClock aria-hidden /> {t('toDos.postpone')}
                </Button>
              </KeyOfTheLine>
            ),
            item: (
              <DropdownMenuItem onSelect={onPostpone}>
                <CalendarClock aria-hidden /> {t('toDos.postpone')}
              </DropdownMenuItem>
            ),
          }
        }
        last={
          toDo._links.erase && {
            button: (
              <KeyOfTheLine shortcut="Delete" label={t('common.remove')}>
                <Button
                  variant="outline"
                  size="sm"
                  aria-label={t('toDos.erase', { text: toDo.text })}
                  className="hover:bg-destructive/10 hover:text-destructive"
                  onClick={askToErase}
                >
                  <Trash2 aria-hidden /> {t('common.remove')}
                </Button>
              </KeyOfTheLine>
            ),
            item: (
              <DropdownMenuItem variant="destructive" onSelect={askToErase}>
                <Trash2 aria-hidden /> {t('common.remove')}
              </DropdownMenuItem>
            ),
          }
        }
      />
      <Confirmation
        open={confirming}
        onOpenChange={setConfirming}
        title={t('toDos.eraseTitle', { text: toDo.text })}
        description={t('toDos.eraseDescription')}
        keep={t('toDos.keep')}
        confirm={t('toDos.eraseConfirm')}
        onConfirm={() => eraseOnceItsToastCloses(toDo, onLeave)}
      />
    </>
  )
}

/** The menu that erases the to-do. */
export function EraseMenu({ toDo }: { toDo: ToDo }) {
  const { t } = useTranslation()
  const erase = useEraseToDo()

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" size="icon" aria-label={t('toDos.menu', { text: toDo.text })}>
          <EllipsisVertical aria-hidden />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropdownMenuItem variant="destructive" onSelect={() => erase.mutate({ link: toDo._links.erase })}>
          <Trash2 aria-hidden /> {t('common.remove')}
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  )
}
