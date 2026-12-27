import { daysAfter } from '@/shared/lib/days-after'
import type { ToDo } from './queries'

/** "2026-11-13", in the browser's time zone. */
export const dayOf = (moment: Date) =>
  [moment.getFullYear(), moment.getMonth() + 1, moment.getDate()]
    .map((part) => String(part).padStart(2, '0'))
    .join('-')

/** "08:30", in the browser's time zone. */
const hourOf = (moment: Date) =>
  [moment.getHours(), moment.getMinutes()].map((part) => String(part).padStart(2, '0')).join(':')

export const tomorrowOf = (now: Date) => dayOf(daysAfter(now, 1))

export const isOverdue = (toDo: Pick<ToDo, 'dueOn' | 'dueAt' | 'doneAt'>, now: Date) => {
  if (toDo.doneAt) {
    return false
  }
  const today = dayOf(now)
  return (
    toDo.dueOn < today || (toDo.dueOn === today && Boolean(toDo.dueAt) && (toDo.dueAt ?? '') < hourOf(now))
  )
}

/** The API orders the to-dos, those to do first. */
export const split = (toDos: ToDo[]) => ({
  toDo: toDos.filter((toDo) => !toDo.doneAt),
  done: toDos.filter((toDo) => Boolean(toDo.doneAt)),
})
