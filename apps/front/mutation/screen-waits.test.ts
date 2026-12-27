import { getConfig } from '@testing-library/react'
import { describe, expect, it } from 'vitest'
import './screen-waits.ts'

describe("the screens' waits under mutation", () => {
  it('give a findBy or a waitFor 5 s instead of 1 s', () => {
    expect(getConfig().asyncUtilTimeout).toBe(5_000)
  })
})
