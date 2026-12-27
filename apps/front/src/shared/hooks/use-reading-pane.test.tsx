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
function useThePane(rows: readonly { id: string }[], initially?: ChosenRow, complete = true) {
  const [chosen, choose] = useState(initially)
  return { ...useReadingPane(rows, { chosen, choose, complete }), chosen }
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

describe('a list’s return to the row chosen before leaving it', () => {
  it('lands on the chosen row once it holds it', () => {
    aScreen(false)

    const { result } = renderHook(() => useThePane(ROWS, { id: 'second' }))

    expect(result.current.landsOn).toBe('second')
  })

  it('seeks the chosen row while it does not hold it and more rows follow', () => {
    aScreen(false)

    const { result } = renderHook(() => useThePane(ROWS, { id: 'third' }, false))

    expect(result.current).toMatchObject({ seeks: true, landsOn: undefined })
  })

  it('seeks no more once it holds all its rows, without the chosen row or the rows around it', () => {
    aScreen(false)

    const { result } = renderHook(() => useThePane(ROWS, { id: 'third' }, true))

    expect(result.current).toMatchObject({ seeks: false, landsOn: undefined })
  })

  it('lands on the row that followed the chosen one once the chosen row left the list, more rows to come', () => {
    aScreen(false)

    const { result } = renderHook(() =>
      useThePane([FIRST, THIRD], { id: 'second', following: 'third', preceding: 'first' }, false),
    )

    expect(result.current).toMatchObject({ seeks: false, landsOn: 'third' })
  })

  it('chooses the row it lands on in place of the chosen row that left the list', () => {
    aScreen(false)

    const { result } = renderHook(() =>
      useThePane([FIRST, THIRD], { id: 'second', following: 'third', preceding: 'first' }),
    )

    expect(result.current.chosen).toEqual({ id: 'third', following: undefined, preceding: 'first' })
  })

  it('seeks no more once it landed, whatever rows a new search shows', () => {
    aScreen(false)
    const { result, rerender } = renderHook(
      ({ rows, complete }) => useThePane(rows, { id: 'second' }, complete),
      {
        initialProps: { rows: ROWS, complete: true },
      },
    )

    rerender({ rows: [THIRD], complete: false })

    expect(result.current).toMatchObject({ seeks: false, landsOn: 'second' })
  })

  it('does not land on a row the member chooses after the list opened', () => {
    aScreen(false)
    const { result } = renderHook(() => useThePane(ROWS))

    act(() => result.current.preview(SECOND))

    expect(result.current).toMatchObject({ seeks: false, landsOn: undefined })
  })

  it('lands on the row that preceded the chosen one once it holds all its rows, without the row that followed', () => {
    aScreen(false)

    const { result } = renderHook(() =>
      useThePane([FIRST], { id: 'second', following: 'third', preceding: 'first' }),
    )

    expect(result.current).toMatchObject({ seeks: false, landsOn: 'first' })
  })

  it('seeks the row that followed the chosen one while more rows may hold it', () => {
    aScreen(false)

    const { result } = renderHook(() =>
      useThePane([FIRST], { id: 'second', following: 'third', preceding: 'first' }, false),
    )

    expect(result.current).toMatchObject({ seeks: true, landsOn: undefined })
  })
})
