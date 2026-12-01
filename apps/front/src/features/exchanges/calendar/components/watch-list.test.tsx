import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { renderInARouter } from '@/test/render-in-a-router'
import { parseDay } from '../dates'
import type { WatchLine } from '../watch-list'
import { WatchList } from './watch-list'

/** « À surveiller », under the calendar's legend. */

async function showTheWatchList(lines: WatchLine[], onOpen = vi.fn()) {
  await renderInARouter(<WatchList lines={lines} onOpen={onOpen} />)
  return screen.findByRole('region', { name: 'À surveiller' })
}

describe('what the calendar watches over', () => {
  it('opens the exchange that falls on a Sunday', async () => {
    const onOpen = vi.fn()
    const box = await showTheWatchList(
      [{ kind: 'exchange', day: parseDay('2026-11-29'), id: 'sunday', channel: 'meeting', holiday: null }],
      onOpen,
    )

    await userEvent.click(
      within(box).getByRole('button', { name: 'dim. 29 nov. un rendez-vous tombe un dimanche.' }),
    )

    expect(onOpen).toHaveBeenCalledWith('sunday')
  })

  it('names the public holiday an exchange falls on', async () => {
    const box = await showTheWatchList([
      {
        kind: 'exchange',
        day: parseDay('2026-12-25'),
        id: 'christmas',
        channel: 'call',
        holiday: 'christmas',
      },
    ])

    expect(within(box).getByRole('button')).toHaveTextContent(
      'ven. 25 déc. un appel tombe un jour férié (Noël).',
    )
  })

  it('announces school holidays starting in every zone', async () => {
    const box = await showTheWatchList([
      { kind: 'schoolHolidays', day: parseDay('2026-12-19'), holidays: 'christmas', zones: ['A', 'B', 'C'] },
    ])

    expect(within(box).getByRole('listitem')).toHaveTextContent(
      'sam. 19 déc. début des vacances de Noël, toutes zones.',
    )
  })

  it('names the zones whose school holidays start', async () => {
    const box = await showTheWatchList([
      { kind: 'schoolHolidays', day: parseDay('2027-02-06'), holidays: 'winter', zones: ['A', 'C'] },
    ])

    expect(within(box).getByRole('listitem')).toHaveTextContent(
      'sam. 6 févr. début des vacances d’hiver, zones A et C.',
    )
  })

  it('announces public holidays in a row that Alsace-Moselle keeps', async () => {
    const box = await showTheWatchList([
      {
        kind: 'publicHolidays',
        day: parseDay('2026-12-25'),
        holidays: ['christmas', 'saintStephensDay'],
        regional: true,
      },
    ])

    expect(within(box).getByRole('listitem')).toHaveTextContent(
      'ven. 25 et sam. 26 déc. fériés en Alsace-Moselle.',
    )
  })

  it('names a public holiday the whole country keeps', async () => {
    const box = await showTheWatchList([
      { kind: 'publicHolidays', day: parseDay('2026-12-25'), holidays: ['christmas'], regional: false },
    ])

    expect(within(box).getByRole('listitem')).toHaveTextContent('ven. 25 déc. férié : Noël.')
  })

  it('says in one line when there is nothing to watch over', async () => {
    const box = await showTheWatchList([])

    expect(within(box).getByText('Rien à surveiller ce mois-ci ni le suivant.')).toBeInTheDocument()
  })
})
