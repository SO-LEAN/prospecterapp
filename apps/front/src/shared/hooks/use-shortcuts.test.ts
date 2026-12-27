import { renderHook } from '@testing-library/react'
import { afterEach, describe, expect, it, vi } from 'vitest'
import {
  conflictsIn,
  type KeyShortcut,
  readsAPageKey,
  useKeysReadBy,
  useShortcutsOnThePage,
  useShortcutsShown,
} from './use-shortcuts'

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

describe('the shortcuts shown', () => {
  const NOTE: KeyShortcut[] = [{ keys: ['L'], does: 'note' }]
  const PLAN: KeyShortcut[] = [{ keys: ['P'], does: 'plan' }]

  it('are those of the components mounted, until each unmounts', () => {
    const note = renderHook(() => useShortcutsShown(NOTE))
    renderHook(() => useShortcutsShown(PLAN))
    const onThePage = renderHook(() => useShortcutsOnThePage())

    note.unmount()

    expect(onThePage.result.current).toEqual(PLAN)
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

describe('readsAPageKey', () => {
  /** A key pressed on the given element, with the given modifiers. */
  function aKeyOn(target: Element, modifiers: KeyboardEventInit = {}): KeyboardEvent {
    let pressed: KeyboardEvent | undefined
    target.addEventListener('keydown', (event) => {
      pressed = event as KeyboardEvent
    })
    target.dispatchEvent(new KeyboardEvent('keydown', { key: 'p', bubbles: true, ...modifiers }))
    return pressed as KeyboardEvent
  }

  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('reads a key pressed on the page', () => {
    expect(readsAPageKey(aKeyOn(document.body))).toBe(true)
  })

  it.each([
    ['Alt', { altKey: true }],
    ['Ctrl', { ctrlKey: true }],
    ['Meta', { metaKey: true }],
  ])('leaves a key held with %s to the browser', (_, modifiers) => {
    expect(readsAPageKey(aKeyOn(document.body, modifiers))).toBe(false)
  })

  it('leaves a key typed in a field to the field', () => {
    const field = document.body.appendChild(document.createElement('input'))

    expect(readsAPageKey(aKeyOn(field))).toBe(false)
  })

  it('leaves a key pressed in a dialog to the dialog', () => {
    const dialog = document.body.appendChild(document.createElement('div'))
    dialog.dataset.slot = 'dialog-content'
    const button = dialog.appendChild(document.createElement('button'))

    expect(readsAPageKey(aKeyOn(button))).toBe(false)
  })

  it('leaves a key pressed in an open list to the list, which searches with it', () => {
    const list = document.body.appendChild(document.createElement('div'))
    list.setAttribute('role', 'listbox')
    const option = list.appendChild(document.createElement('div'))
    option.setAttribute('role', 'option')

    expect(readsAPageKey(aKeyOn(option))).toBe(false)
  })

  it('leaves a key pressed in an open menu to the menu, which searches with it', () => {
    const menu = document.body.appendChild(document.createElement('div'))
    menu.setAttribute('role', 'menu')
    const item = menu.appendChild(document.createElement('div'))
    item.setAttribute('role', 'menuitem')

    expect(readsAPageKey(aKeyOn(item))).toBe(false)
  })

  it('leaves a key pressed in an open drop-down to the drop-down, such as a date picker', () => {
    const dropDown = document.body.appendChild(document.createElement('div'))
    dropDown.dataset.slot = 'popover-content'
    const day = dropDown.appendChild(document.createElement('button'))

    expect(readsAPageKey(aKeyOn(day))).toBe(false)
  })

  it('reads a key pressed in a drop-down that leaves its keys to the page, such as the calendar’s small month', () => {
    const dropDown = document.body.appendChild(document.createElement('div'))
    dropDown.dataset.slot = 'popover-content'
    dropDown.dataset.leavesKeysToThePage = ''
    const day = dropDown.appendChild(document.createElement('button'))

    expect(readsAPageKey(aKeyOn(day))).toBe(true)
  })
})
