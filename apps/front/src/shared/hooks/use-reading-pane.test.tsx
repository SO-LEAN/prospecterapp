import { act, renderHook } from '@testing-library/react'
import { useState } from 'react'
import { afterEach, describe, expect, it } from 'vitest'
import { type ChosenRow, useReadingPane } from './use-reading-pane'

const FIRST = { id: 'first' }
const SECOND = { id: 'second' }
const THIRD = { id: 'third' }
const ROWS = [FIRST, SECOND]

const theRealMatchMedia = window.matchMedia

/** A screen as wide as given, whose width the test may change afterwards. */
function aScreen(wide: boolean) {
  const listeners = new Set<() => void>()
  const screen = { wide }
  window.matchMedia = (query: string) =>
    ({
      get matches() {
        return query === '(min-width: 64rem)' && screen.wide
      },
      media: query,
      addEventListener: (type: string, listener: () => void) => type === 'change' && listeners.add(listener),
      removeEventListener: (_: string, listener: () => void) => listeners.delete(listener),
    }) as unknown as MediaQueryList

  return {
    becomes: (nowWide: boolean) => {
      screen.wide = nowWide
      for (const listener of listeners) listener()
    },
  }
}

/** The reading pane of a list, whose chosen row the test keeps as the address would. */
function useThePane(rows: readonly { id: string }[], initially?: ChosenRow) {
  const [chosen, choose] = useState(initially)
  return { ...useReadingPane(rows, { chosen, choose }), chosen }
}

afterEach(() => {
  window.matchMedia = theRealMatchMedia
})

describe('a list’s reading pane', () => {
  it('previews the first row before the member chooses one, on a wide screen', () => {
    aScreen(true)

    const { result } = renderHook(() => useThePane(ROWS))

    expect(result.current.previewed).toBe(FIRST)
  })

  it('previews the row the member chooses, on a narrow screen', () => {
    aScreen(false)
    const { result } = renderHook(() => useThePane(ROWS))

    act(() => result.current.preview(SECOND))

    expect(result.current.previewed).toBe(SECOND)
  })

  it('chooses the row it previews, with the rows around it', () => {
    aScreen(false)
    const { result } = renderHook(() => useThePane([FIRST, SECOND, THIRD]))

    act(() => result.current.preview(SECOND))

    expect(result.current.chosen).toEqual({ id: 'second', following: 'third', preceding: 'first' })
  })

  it('previews the row already chosen, on a wide screen', () => {
    aScreen(true)

    const { result } = renderHook(() => useThePane(ROWS, { id: 'second' }))

    expect(result.current.previewed).toBe(SECOND)
  })

  it('keeps its preview closed on the row already chosen, on a narrow screen', () => {
    aScreen(false)

    const { result } = renderHook(() => useThePane(ROWS, { id: 'second' }))

    expect(result.current.previewed).toBeUndefined()
  })

  it('previews nothing once the member closes it, even on a wide screen', () => {
    aScreen(true)
    const { result } = renderHook(() => useThePane(ROWS))

    act(() => result.current.close())

    expect(result.current.previewed).toBeUndefined()
  })

  it('previews nothing before the member chooses a row, on a narrow screen', () => {
    aScreen(false)

    const { result } = renderHook(() => useThePane(ROWS))

    expect(result.current.previewed).toBeUndefined()
  })

  it('previews the first row again once the chosen one left the list, on a wide screen', () => {
    aScreen(true)
    const { result, rerender } = renderHook(({ rows }) => useThePane(rows), {
      initialProps: { rows: ROWS },
    })
    act(() => result.current.preview(SECOND))

    rerender({ rows: [FIRST] })

    expect(result.current.previewed).toBe(FIRST)
  })

  it('opens the first row once the screen widens', () => {
    const theScreen = aScreen(false)
    const { result } = renderHook(() => useThePane(ROWS))

    act(() => theScreen.becomes(true))

    expect(result.current.previewed).toBe(FIRST)
  })
})
