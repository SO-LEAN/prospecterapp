import { describe, expect, it } from 'vitest'
import { conflictsIn } from './use-shortcuts'

describe('conflictsIn', () => {
  it('names a key that two shortcuts of a screen take', () => {
    expect(
      conflictsIn([
        { keys: ['N'], does: 'new' },
        { keys: ['L'], does: 'note' },
        { keys: ['N'], does: 'nextRecipient' },
      ]),
    ).toEqual(['N'])
  })

  it('names a key that is a shortcut alone and the first key of another', () => {
    expect(
      conflictsIn([
        { keys: ['G', 'A'], does: 'goToday' },
        { keys: ['G'], does: 'agenda' },
      ]),
    ).toEqual(['G'])
  })

  it('finds no conflict between sequences that start alike, nor between a sequence and the key it ends with', () => {
    expect(
      conflictsIn([
        { keys: ['G', 'A'], does: 'goToday' },
        { keys: ['G', 'K'], does: 'goCalendar' },
        { keys: ['A'], does: 'agenda' },
      ]),
    ).toEqual([])
  })
})
