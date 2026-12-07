import { renderHook } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { queueKeyOf, useQueueKeys } from './keys'

type Modifier = 'altKey' | 'ctrlKey' | 'metaKey'

const pressed = (key: string, target: EventTarget | null = document.body, modifier?: Modifier) =>
  queueKeyOf({
    key,
    target,
    altKey: false,
    ctrlKey: false,
    metaKey: false,
    ...(modifier && { [modifier]: true }),
  })

describe('queueKeyOf', () => {
  it('moves to the next line on J', () => {
    expect(pressed('j')).toEqual({ kind: 'move', step: 1 })
  })

  it('moves to the previous line on K', () => {
    expect(pressed('k')).toEqual({ kind: 'move', step: -1 })
  })

  it('reads a key typed with Shift or Caps Lock as its letter', () => {
    expect(pressed('J')).toEqual({ kind: 'move', step: 1 })
  })

  it.each(['F', 'M', 'R', 'X', 'T'])('reads %s as the key of a gesture on the active line', (key) => {
    expect(pressed(key.toLowerCase())).toEqual({ kind: 'gesture', key })
  })

  it('reads Delete as the key of a gesture on the active line', () => {
    expect(pressed('Delete')).toEqual({ kind: 'gesture', key: 'Delete' })
  })

  it.each(['E', 'D'])('reads %s as no gesture: each intention has one key', (key) => {
    expect(pressed(key.toLowerCase())).toBeUndefined()
  })

  it('leaves the keys to a field being typed in', () => {
    expect(pressed('j', document.createElement('input'))).toBeUndefined()
    expect(pressed('f', document.createElement('textarea'))).toBeUndefined()
  })

  it('leaves the keys to a dialog or a panel open over the page', () => {
    const panel = document.createElement('div')
    panel.setAttribute('data-slot', 'sheet-content')
    const button = panel.appendChild(document.createElement('button'))
    expect(pressed('m', button)).toBeUndefined()
  })

  it.each<Modifier>(['altKey', 'ctrlKey', 'metaKey'])(
    'leaves the keys combined with %s to the browser',
    (modifier) => {
      expect(pressed('r', document.body, modifier)).toBeUndefined()
    },
  )

  it('knows no other key', () => {
    expect(pressed('q')).toBeUndefined()
    expect(pressed('Backspace')).toBeUndefined()
    expect(pressed('Enter')).toBeUndefined()
  })
})

describe('useQueueKeys', () => {
  const press = (key: string, alreadyHandled = false) => {
    const event = new KeyboardEvent('keydown', { key, cancelable: true })
    if (alreadyHandled) event.preventDefault()
    window.dispatchEvent(event)
    return event
  }

  it('takes the key of the queue for itself', () => {
    const onKey = vi.fn()
    renderHook(() => useQueueKeys(onKey))

    const event = press('r')

    expect(onKey).toHaveBeenCalledWith({ kind: 'gesture', key: 'R' })
    expect(event.defaultPrevented).toBe(true)
  })

  it('leaves a key already handled', () => {
    const onKey = vi.fn()
    renderHook(() => useQueueKeys(onKey))

    press('j', true)

    expect(onKey).not.toHaveBeenCalled()
  })

  it('leaves any other key', () => {
    const onKey = vi.fn()
    renderHook(() => useQueueKeys(onKey))

    expect(press('q').defaultPrevented).toBe(false)
    expect(onKey).not.toHaveBeenCalled()
  })

  it('listens no more once gone', () => {
    const onKey = vi.fn()
    const { unmount } = renderHook(() => useQueueKeys(onKey))
    unmount()

    expect(press('j').defaultPrevented).toBe(false)
    expect(onKey).not.toHaveBeenCalled()
  })
})
