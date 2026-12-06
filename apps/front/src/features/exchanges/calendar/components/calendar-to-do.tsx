import { TriangleAlert } from 'lucide-react'
import { type ComponentProps, createContext, type DragEvent, type ReactNode, use } from 'react'
import { useTranslation } from 'react-i18next'
import type { Link } from '@/shared/api/commands'
import { formatClockTime } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { ToDoPill } from '@/shared/ui/event/to-do-pill'
import type { CalendarToDo } from '../queries'
import { movedTo, type ToDoRevision } from '../to-dos'

/** The type of what a dragged to-do carries. It tells the to-do apart from the exchanges that the grid moves with its own gestures. */
const TO_DO_DRAGGED = 'application/x-prospecter-to-do'

/**
 * The box that ticks a to-do off or unticks it. The route that composes the to-dos gives it, because a feature never
 * imports another.
 */
export const ToDoBoxOf = createContext<(toDo: CalendarToDo) => ReactNode>(() => null)

type Props = Omit<ComponentProps<'div'>, 'children'> & {
  toDo: CalendarToDo
  late: boolean
  /** Writes « En retard » beside its icon where there is room for it. Otherwise only screen readers say it. */
  withTheLateLabel?: boolean
}

/**
 * A calendar to-do: its box, its hour when given, and its text, on an amber pill. A done to-do stays, filled and
 * struck through. A late one shows its lateness by a red edge, an icon and « En retard », never by the colour alone,
 * and pulses once when shown. When the API lets the member revise it, they can drag it to another day. The class
 * names style the pill.
 */
export function CalendarToDoChip({ toDo, late, withTheLateLabel = false, className, ...props }: Props) {
  const { t } = useTranslation()
  const boxOf = use(ToDoBoxOf)

  return (
    // biome-ignore lint/a11y/noStaticElementInteractions: dragging is a shortcut of the pointer, the keyboard revises the day of a to-do from its card
    <div
      draggable={Boolean(toDo._links.revise)}
      onDragStart={(event) => event.dataTransfer.setData(TO_DO_DRAGGED, toDo.id)}
      data-late={late ? '' : undefined}
      className={cn(
        'min-w-0 select-none rounded-md',
        toDo._links.revise && 'cursor-grab',
        late && 'motion-safe:animate-late-once',
      )}
      {...props}
    >
      <ToDoPill done={Boolean(toDo.doneAt)} late={late} box={boxOf(toDo)} className={className}>
        {toDo.dueAt && <span className="shrink-0 tabular-nums">{formatClockTime(toDo.dueAt)}</span>}
        <span title={toDo.text} className="min-w-0 truncate">
          {toDo.text}
        </span>
        {late && (
          <>
            <TriangleAlert aria-hidden className="size-3 shrink-0" />
            <span className={withTheLateLabel ? 'shrink-0 font-medium' : 'sr-only'}>
              {t('calendar.late')}
            </span>
          </>
        )}
      </ToDoPill>
    </div>
  )
}

/** Revises a to-do by following its `revise` link. The route that composes the to-dos gives it. */
export type ReviseToDo = (link: Link, revision: ToDoRevision) => void

/**
 * Where a to-do is dropped to change its day, keeping its hour: a day in the grid, in the month, or a day's all-day
 * band. A drop on its own day changes nothing.
 */
export function toDoDrop(toDos: CalendarToDo[], reviseToDo: ReviseToDo) {
  return (day: string) => ({
    onDragOver: (event: DragEvent) => {
      if (event.dataTransfer.types.includes(TO_DO_DRAGGED)) event.preventDefault()
    },
    onDrop: (event: DragEvent) => {
      const toDo = toDos.find(({ id }) => id === event.dataTransfer.getData(TO_DO_DRAGGED))
      if (!toDo?._links.revise || toDo.dueOn === day) return
      event.preventDefault()
      reviseToDo(toDo._links.revise, movedTo(toDo, day))
    },
  })
}
