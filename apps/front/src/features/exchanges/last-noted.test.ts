import { afterEach, describe, expect, it, vi } from 'vitest'
import { lastNoted, rememberNoted } from './last-noted'

const STORAGE_KEY = 'prospecter.lastNoted'

afterEach(() => {
  vi.restoreAllMocks()
})

describe('the last exchange logged', () => {
  it('is a call made before any exchange is logged', () => {
    expect(lastNoted()).toEqual({ channel: 'call', direction: 'outbound' })
  })

  it('is the channel and the direction remembered', () => {
    rememberNoted({ channel: 'email', direction: 'inbound' })

    expect(lastNoted()).toEqual({ channel: 'email', direction: 'inbound' })
  })

  it('is a call made when the browser holds a channel that no longer exists', () => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ channel: 'fax', direction: 'inbound' }))

    expect(lastNoted()).toEqual({ channel: 'call', direction: 'outbound' })
  })

  it('is a call made when the browser holds a direction that does not exist', () => {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ channel: 'email', direction: 'sideways' }))

    expect(lastNoted()).toEqual({ channel: 'call', direction: 'outbound' })
  })

  it('is a call made when the browser refuses its storage', () => {
    vi.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
      throw new DOMException('refused', 'SecurityError')
    })

    expect(lastNoted()).toEqual({ channel: 'call', direction: 'outbound' })
  })

  it('is forgotten without a failure when the browser refuses to keep it', () => {
    vi.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
      throw new DOMException('full', 'QuotaExceededError')
    })

    expect(() => rememberNoted({ channel: 'email', direction: 'inbound' })).not.toThrow()
  })
})
