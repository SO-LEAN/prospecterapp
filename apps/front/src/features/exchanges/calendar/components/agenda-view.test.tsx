import { screen } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { periodOf } from '../dates'
import type { CalendarExchange } from '../queries'
import { AgendaView } from './agenda-view'

/** The calendar as a list, the view a phone opens first. */

const NOW = new Date(2026, 10, 27, 10, 0)

let identity = 0
const aPlannedCall = (occurredAt: Date, name: string): CalendarExchange => {
  const id = `0190a1c0-0000-7000-8000-${String(++identity).padStart(12, '0')}`
  return {
    exchange: {
      id,
      channel: 'call',
      direction: 'outbound',
      occurredAt: occurredAt.toISOString(),
      status: 'planned',
      durationInMinutes: 30,
      textFlagged: false,
      textToRedact: false,
      toRedact: false,
      organizationIds: [],
      attachmentCount: 0,
      contactToAttach: false,
      bookedByLink: false,
      createdByAnAI: false,
      _links: { self: { href: `/api/exchanges/${id}`, method: 'GET' } },
    },
    interlocutor: { kind: 'person', id: `${id}a`, name, presence: 'present' },
  }
}

async function showTheAgenda(items: CalendarExchange[]) {
  await renderInARouter(
    <AgendaView
      period={periodOf('agenda', NOW)}
      items={items}
      toDos={[]}
      late={new Set()}
      now={NOW}
      onOpen={vi.fn()}
      todayAsked={0}
    />,
  )
}

describe('the agenda', () => {
  it('says a weekend day is not a working day, and only a weekend day', async () => {
    await showTheAgenda([
      aPlannedCall(new Date(2026, 10, 27, 11, 0), 'Ada Lovelace'),
      aPlannedCall(new Date(2026, 10, 28, 9, 0), 'Alan Turing'),
      aPlannedCall(new Date(2026, 10, 29, 18, 45), 'Grace Hopper'),
    ])

    expect(screen.getAllByRole('heading', { level: 2 }).map((day) => day.textContent)).toEqual([
      'Vendredi 27 novembre 2026Aujourd’hui',
      'Samedi 28 novembre 2026non ouvré',
      'Dimanche 29 novembre 2026non ouvré',
    ])
  })

  it('paints a weekend day’s heading in the weekend’s warm grey, and says « non ouvré » in the holidays’ orange', async () => {
    await showTheAgenda([
      aPlannedCall(new Date(2026, 10, 27, 11, 0), 'Ada Lovelace'),
      aPlannedCall(new Date(2026, 10, 29, 18, 45), 'Grace Hopper'),
    ])

    const [friday, sunday] = screen.getAllByRole('heading', { level: 2 })
    expect(friday).not.toHaveClass('bg-day-weekend')
    expect(sunday).toHaveClass('bg-day-weekend')
    expect(screen.getByText('non ouvré')).toHaveClass('text-day-holiday')
  })

  it('writes today’s heading in the primary colour, and no other day’s', async () => {
    await showTheAgenda([
      aPlannedCall(new Date(2026, 10, 27, 11, 0), 'Ada Lovelace'),
      aPlannedCall(new Date(2026, 10, 30, 9, 0), 'Alan Turing'),
    ])

    const [today, monday] = screen.getAllByRole('heading', { level: 2 })
    expect(today).toHaveClass('text-primary')
    expect(monday).not.toHaveClass('text-primary')
  })

  it('starts each week with its number, before its first day that holds something', async () => {
    await showTheAgenda([
      aPlannedCall(new Date(2026, 10, 27, 11, 0), 'Ada Lovelace'),
      aPlannedCall(new Date(2026, 10, 29, 18, 45), 'Grace Hopper'),
      aPlannedCall(new Date(2026, 11, 1, 9, 0), 'Alan Turing'),
    ])

    const numbers = Array.from(document.querySelectorAll('[data-slot="week-number"]'))
    expect(numbers.map((number) => number.textContent)).toEqual(['S48', 'S49'])
    expect(numbers[1]?.nextElementSibling).toHaveTextContent('Mardi 1 décembre 2026')
  })
})
