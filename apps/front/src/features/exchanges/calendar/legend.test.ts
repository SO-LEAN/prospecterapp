import { describe, expect, it } from 'vitest'
import type { Channel } from '@/shared/ui/event/channel'
import type { DayContext } from './days'
import { contextShownOf, shownOf } from './legend'

const anExchange = (channel: Channel) => ({ exchange: { channel } })
const A_TO_DO = { text: 'Relancer' }

describe('shownOf', () => {
  it('shows everything while the legend hides nothing', () => {
    const calendar = { items: [anExchange('call'), anExchange('email')], toDos: [A_TO_DO] }

    expect(shownOf(calendar, [])).toEqual(calendar)
  })

  it('hides the exchanges of each family the legend hides, whatever their written channel', () => {
    const calendar = {
      items: [anExchange('call'), anExchange('email'), anExchange('linkedIn'), anExchange('videoCall')],
      toDos: [A_TO_DO],
    }

    expect(shownOf(calendar, ['written', 'video'])).toEqual({ items: [anExchange('call')], toDos: [A_TO_DO] })
  })

  it('hides the to-dos when the legend hides them', () => {
    const calendar = { items: [anExchange('meeting')], toDos: [A_TO_DO] }

    expect(shownOf(calendar, ['toDo'])).toEqual({ items: [anExchange('meeting')], toDos: [] })
  })
})

describe('contextShownOf', () => {
  const CHRISTMAS: DayContext = {
    weekend: false,
    holiday: { name: 'christmas', regional: false },
    schoolHolidays: [{ holidays: 'christmas', zones: ['B'] }],
  }

  it('leaves out the school holidays when the legend hides them', () => {
    expect(contextShownOf(CHRISTMAS, ['schoolHolidays'])).toEqual({ ...CHRISTMAS, schoolHolidays: [] })
  })

  it('leaves out the public holiday when the legend hides the public holidays, the weekend still shown', () => {
    const saintStephen: DayContext = { ...CHRISTMAS, weekend: true }

    expect(contextShownOf(saintStephen, ['holidays'])).toEqual({ ...saintStephen, holiday: null })
  })

  it('shows the whole context while the legend hides only events', () => {
    expect(contextShownOf(CHRISTMAS, ['call', 'toDo'])).toEqual(CHRISTMAS)
  })
})
