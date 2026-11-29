import { daysAfter } from '@/shared/lib/days-after'
import { formatCalendarDay } from '@/shared/lib/format'
import type { ToDo } from './queries'

/** "2026-11-13": a moment's day in the browser's time zone, in the format the API reads for a due day. */
export const dayOf = (moment: Date) =>
  [moment.getFullYear(), moment.getMonth() + 1, moment.getDate()]
    .map((part) => String(part).padStart(2, '0'))
    .join('-')

/** "08:30": a moment's hour in the browser's time zone. */
const hourOf = (moment: Date) =>
  [moment.getHours(), moment.getMinutes()].map((part) => String(part).padStart(2, '0')).join(':')

/** "2026-11-14": the day after a moment, the day a new to-do is due unless the member says otherwise. */
export const tomorrowOf = (now: Date) => dayOf(daysAfter(now, 1))

/** Still to do after its day, or after its hour on its day. */
export const isOverdue = (toDo: Pick<ToDo, 'dueOn' | 'dueAt' | 'doneAt'>, now: Date) => {
  if (toDo.doneAt) {
    return false
  }
  const today = dayOf(now)
  return (
    toDo.dueOn < today || (toDo.dueOn === today && Boolean(toDo.dueAt) && (toDo.dueAt ?? '') < hourOf(now))
  )
}

/** "2026-11-14" and "08:30" -> "sam. 14 nov. · 8h30": a calendar day, as the prospector wrote it. */
export const formatDue = ({ dueOn, dueAt }: Pick<ToDo, 'dueOn' | 'dueAt'>, now = new Date()) =>
  formatCalendarDay(dueOn, now, dueAt)

/** The API orders the to-dos, those to do first. The list splits them and folds the done ones. */
export const split = (toDos: ToDo[]) => ({
  toDo: toDos.filter((toDo) => !toDo.doneAt),
  done: toDos.filter((toDo) => Boolean(toDo.doneAt)),
})
