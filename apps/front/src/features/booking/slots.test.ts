import { describe, expect, it } from 'vitest'
import { cityOf, endOf } from './slots'

describe('the words of the slots', () => {
  it('names a time zone after its city, its words spaced', () => {
    expect(cityOf('America/New_York')).toBe('New York')
  })

  it('ends a slot once its minutes are over', () => {
    expect(endOf('2026-11-24T09:00:00+01:00', 30)).toBe('2026-11-24T08:30:00.000Z')
  })
})
