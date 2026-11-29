import { describe, expect, it } from 'vitest'
import { dayOf, formatDue, isOverdue, split, tomorrowOf } from './due'
import type { ToDo } from './queries'

/** Friday 13 November 2026, 10:00 in the browser's time zone. */
const FRIDAY = new Date(2026, 10, 13, 10, 0)

const aToDo = (toDo: Partial<ToDo>): ToDo => ({
  id: '0190a1c0-0000-7000-8000-000000000001',
  text: 'Envoyer mon CV',
  dueOn: '2026-11-14',
  dueAt: null,
  doneAt: null,
  heldBy: { name: { firstName: 'Michel', lastName: 'Maier' }, email: null },
  contact: null,
  _links: { self: { href: '/api/to-dos/0190a1c0-0000-7000-8000-000000000001', method: 'GET' } },
  ...toDo,
})

describe('the day a new to-do is due', () => {
  it('is tomorrow', () => {
    expect(tomorrowOf(FRIDAY)).toBe('2026-11-14')
  })

  it('crosses the end of a month', () => {
    expect(tomorrowOf(new Date(2026, 10, 30, 9))).toBe('2026-12-01')
    expect(dayOf(new Date(2026, 0, 5))).toBe('2026-01-05')
  })
})

describe('a to-do overdue', () => {
  it('is still to do past its day', () => {
    expect(isOverdue(aToDo({ dueOn: '2026-11-12' }), FRIDAY)).toBe(true)
  })

  it('is still to do past its hour on its day', () => {
    expect(isOverdue(aToDo({ dueOn: '2026-11-13', dueAt: '09:30' }), FRIDAY)).toBe(true)
    expect(isOverdue(aToDo({ dueOn: '2026-11-13', dueAt: '10:30' }), FRIDAY)).toBe(false)
  })

  it('is not, due today without an hour, or later', () => {
    expect(isOverdue(aToDo({ dueOn: '2026-11-13' }), FRIDAY)).toBe(false)
    expect(isOverdue(aToDo({ dueOn: '2026-11-14' }), FRIDAY)).toBe(false)
  })

  it('is not, once done', () => {
    expect(isOverdue(aToDo({ dueOn: '2026-11-12', doneAt: '2026-11-13T09:00:00+00:00' }), FRIDAY)).toBe(false)
  })
})

describe('the to-dos of a list', () => {
  it('are split, those to do apart from those done, in the order of the API', () => {
    const first = aToDo({ id: 'a' })
    const done = aToDo({ id: 'b', doneAt: '2026-11-13T09:00:00+00:00' })
    const second = aToDo({ id: 'c' })

    expect(split([first, done, second])).toEqual({ toDo: [first, second], done: [done] })
  })
})

describe('a due day', () => {
  it('reads as written, with its weekday', () => {
    expect(formatDue({ dueOn: '2026-11-14', dueAt: null }, FRIDAY)).toBe('sam. 14 nov.')
  })

  it('reads with its hour when said', () => {
    expect(formatDue({ dueOn: '2026-11-14', dueAt: '08:30' }, FRIDAY)).toBe('sam. 14 nov. · 8h30')
  })
})
