import { CircleCheck, EllipsisVertical, Trash2 } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/shared/ui/dropdown-menu'
import { BOX_COLUMN } from '@/shared/ui/line-columns'
import { LineKbd, useKeysOfTheLine } from '@/shared/ui/line-keys'
import { useEraseToDo } from '../mutations'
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
}

/**
 * One to-do in « À traiter »: its box, the to-do's tile, when it is due, its text and for whom, then how long it has
 * waited. Its tile and its text line up with an exchange's tile and title. A late one has a stripe. Once the to-do is
 * ticked off, its text is struck through and the line folds away. Under reduced motion, the line only fades out. Its
 * toast offers to take the tick back. « Fait » ticks it off as its box does. « Reporter » opens its revision, where a
 * shortcut sets its new day. On a line that answers keys, they show their keys, F and R, which the queue handles. Its
 * links decide which gestures it offers. A record's feed shows a to-do its own way (`ToDoInTheFeed`).
 */
export function ToDoLine({ toDo, daysOverdue, onTickedOff }: Props) {
  const { t } = useTranslation()
  const toggle = useToggle(toDo, { onTickedOff, undoable: true })
  const [postponing, setPostponing] = useState(false)
  const ticked = toggle.checked
  const late = daysOverdue > 0
  const keyOf = useKeysOfTheLine()

  return (
    <FoldsOnceTicked folded={ticked && !toDo.doneAt}>
      <div
        data-to-do
        data-late={late ? '' : undefined}
        className={cn(
          'flex flex-wrap items-center gap-3 rounded-lg border p-3',
          late && 'border-l-4 border-l-warning',
        )}
      >
        <input type="checkbox" className={cn(BOX_COLUMN, 'accent-event-todo')} {...toggle} />
        <span
          data-tile
          className="grid size-6.5 shrink-0 place-items-center rounded-md bg-event-todo-soft text-event-todo"
        >
          <CircleCheck aria-hidden className="size-4" />
        </span>
        <Due toDo={toDo} />
        <div className="min-w-0 flex-1 basis-40">
          <p
            data-slot="line-title"
            className={cn('break-words font-medium text-sm', ticked && 'text-muted-foreground line-through')}
          >
            {toDo.text}
          </p>
          {toDo.contact && <p className="text-muted-foreground text-xs">{contactNameOf(toDo.contact)}</p>}
        </div>
        <div className="ms-auto flex flex-wrap items-center justify-end gap-2">
          <SinceWhenItWaits daysOverdue={daysOverdue} />
          {toDo._links.tickOff && (
            <Button
              size="sm"
              aria-keyshortcuts={keyOf('F')}
              disabled={toggle.disabled}
              onClick={toggle.onChange}
            >
              <CircleCheck aria-hidden /> {t('toDos.markDone')} <LineKbd shortcut="F" />
            </Button>
          )}
          {toDo._links.revise && (
            <Button
              variant="outline"
              size="sm"
              aria-keyshortcuts={keyOf('R')}
              onClick={() => setPostponing(true)}
            >
              {t('toDos.postpone')} <LineKbd shortcut="R" />
            </Button>
          )}
          {toDo._links.erase && <EraseMenu toDo={toDo} />}
        </div>
      </div>
      {toDo._links.revise && <ReviseToDoDialog toDo={toDo} open={postponing} onOpenChange={setPostponing} />}
    </FoldsOnceTicked>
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

/** « Pour aujourd’hui », or « En retard de 3 jours ». */
function SinceWhenItWaits({ daysOverdue }: { daysOverdue: number }) {
  const { t } = useTranslation()

  return daysOverdue > 0 ? (
    <Badge variant="outline" className="border-destructive/30 bg-destructive/10 text-destructive">
      {t('toProcess.overdue', { count: daysOverdue })}
    </Badge>
  ) : (
    <Badge variant="outline" className="border-warning/40 bg-warning/15 text-foreground">
      {t('toProcess.forToday')}
    </Badge>
  )
}
