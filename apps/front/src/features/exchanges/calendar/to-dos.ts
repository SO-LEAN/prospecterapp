import type { components } from '@/shared/api/schema'
import type { CalendarToDo } from './queries'

const MINUTES_IN_AN_HOUR = 60

export type ToDoRevision = components['schemas']['ToDoInput']

/**
 * Keyed by "2026-11-17", in the order they come. A to-do stays on its written day, never converted to an instant
 * (ADR 0134).
 */
export function toDosByDay<ToDo extends Pick<CalendarToDo, 'dueOn'>>(toDos: ToDo[]): Map<string, ToDo[]> {
  const days = new Map<string, ToDo[]>()
  for (const toDo of toDos) days.set(toDo.dueOn, [...(days.get(toDo.dueOn) ?? []), toDo])
  return days
}

/** "08:30" -> 8.5 */
export function hoursOfDue(dueAt: string): number {
  const [hours = 0, minutes = 0] = dueAt.split(':').map(Number)
  return hours + minutes / MINUTES_IN_AN_HOUR
}

export function movedTo(toDo: Pick<CalendarToDo, 'text' | 'dueAt'>, day: string): ToDoRevision {
  return { text: toDo.text, dueOn: day, dueAt: toDo.dueAt ?? null }
}
