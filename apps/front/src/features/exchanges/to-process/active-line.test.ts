import { act, renderHook } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import { useActiveLine } from './active-line'

const theLines = (present: readonly string[]) =>
  renderHook(({ lines }) => useActiveLine(lines), { initialProps: { lines: present } })

describe('the active line of « À traiter »', () => {
  it('is the first line as the list opens', () => {
    const { result } = theLines(['a', 'b', 'c'])

    expect(result.current.active).toBe('a')
  })

  it('is none while no line is present', () => {
    const { result } = theLines([])

    expect(result.current.active).toBeUndefined()
  })

  it('moves to the next line and back, and stays within the list', () => {
    const { result } = theLines(['a', 'b'])

    act(() => result.current.move(1))
    expect(result.current.active).toBe('b')
    act(() => result.current.move(1))
    expect(result.current.active).toBe('b')
    act(() => result.current.move(-1))
    act(() => result.current.move(-1))
    expect(result.current.active).toBe('a')
  })

  it('becomes the line I designate, and J or K moves from there', () => {
    const { result } = theLines(['a', 'b', 'c'])

    act(() => result.current.choose('c'))
    expect(result.current.active).toBe('c')
    act(() => result.current.move(-1))
    expect(result.current.active).toBe('b')
  })

  it('stays the same line when the list, read again, inserts a line above it', () => {
    const { result, rerender } = theLines(['a', 'b', 'c'])
    act(() => result.current.move(1))

    rerender({ lines: ['new', 'a', 'b', 'c'] })

    expect(result.current.active).toBe('b')
  })

  it('stays the first line by its key, before any choice, when the list inserts a line above it', () => {
    const { result, rerender } = theLines(['a', 'b'])

    rerender({ lines: ['new', 'a', 'b'] })

    expect(result.current.active).toBe('a')
  })

  it('keeps the line that took its place by its key in turn', () => {
    const { result, rerender } = theLines(['a', 'b', 'c'])
    act(() => result.current.move(1))
    rerender({ lines: ['a', 'c'] })

    rerender({ lines: ['new', 'a', 'c'] })

    expect(result.current.active).toBe('c')
  })

  it('comes back on the line given back after a key pressed while no line was present', () => {
    const { result, rerender } = theLines(['a'])
    rerender({ lines: [] })
    act(() => result.current.move(1))

    rerender({ lines: ['a'] })

    expect(result.current.active).toBe('a')
  })

  it('becomes the line that takes its place once it leaves', () => {
    const { result, rerender } = theLines(['a', 'b', 'c'])
    act(() => result.current.move(1))

    rerender({ lines: ['a', 'c'] })

    expect(result.current.active).toBe('c')
  })

  it('becomes the line before once the last line leaves', () => {
    const { result, rerender } = theLines(['a', 'b'])
    act(() => result.current.move(1))

    rerender({ lines: ['a'] })

    expect(result.current.active).toBe('a')
  })

  it('takes the place where it was last seen, once lines came above it before it left', () => {
    const { result, rerender } = theLines(['a', 'b', 'c'])
    act(() => result.current.move(1))
    rerender({ lines: ['new', 'a', 'b', 'c'] })

    rerender({ lines: ['new', 'a', 'c'] })

    expect(result.current.active).toBe('c')
  })
})
