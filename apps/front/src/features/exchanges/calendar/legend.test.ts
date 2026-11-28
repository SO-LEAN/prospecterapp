import { describe, expect, it } from 'vitest'
import type { Channel } from '@/shared/ui/event/channel'
import { shownOf } from './legend'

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
