import { describe, expect, it } from 'vitest'

import { isAccountNotOpen } from './user-pool-refusal'

describe('isAccountNotOpen', () => {
  it('knows the refusal of a disabled user', () => {
    expect(isAccountNotOpen({ code: 'NotAuthorizedException', message: 'User is disabled.' })).toBe(true)
  })

  it.each([
    ['a wrong password', { code: 'NotAuthorizedException', message: 'Incorrect username or password.' }],
    ['another refusal with the same words', { code: 'UserNotFoundException', message: 'User is disabled.' }],
    ['an error with no code', new Error('User is disabled.')],
    ['no error at all', null],
  ])('does not take %s for it', (_, error) => {
    expect(isAccountNotOpen(error)).toBe(false)
  })
})
