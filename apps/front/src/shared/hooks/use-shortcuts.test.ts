import { renderHook } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { conflictsIn, useKeysReadBy } from './use-shortcuts'

describe('useKeysReadBy, before the page', () => {
  const thePage = vi.fn((event: KeyboardEvent) => event.preventDefault())

  afterEach(() => {
    window.removeEventListener('keydown', thePage)
    thePage.mockClear()
  })

  const press = (key: string) =>
    document.body.dispatchEvent(new KeyboardEvent('keydown', { key, bubbles: true, cancelable: true }))

  it('takes a key it reads before a listener the page registered earlier, which never sees it', () => {
    window.addEventListener('keydown', thePage)
    const onKey = vi.fn()
    renderHook(() =>
      useKeysReadBy((event) => (event.key === 'g' ? 'going' : undefined), onKey, { beforeThePage: true }),
    )

    press('g')

    expect(onKey).toHaveBeenCalledWith('going')
    expect(thePage).not.toHaveBeenCalled()
  })

  it('leaves the page a key it does not read', () => {
    window.addEventListener('keydown', thePage)
    renderHook(() => useKeysReadBy(() => undefined, vi.fn(), { beforeThePage: true }))

    press('t')

    expect(thePage).toHaveBeenCalledOnce()
  })
})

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
