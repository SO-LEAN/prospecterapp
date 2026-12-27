import { QueryClient } from '@tanstack/react-query'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { aDisplayedQuery } from '@/test/displayed-queries'
import { queryKeys } from './keys'
import { readTheTemperaturesAgain } from './temperatures'

const WHAT_SHOWS_A_TEMPERATURE = [
  queryKeys.organization,
  queryKeys.organizationList,
  queryKeys.contact,
  queryKeys.contactList,
]

describe('readTheTemperaturesAgain', () => {
  beforeEach(() => {
    vi.useFakeTimers()
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('reads each displayed sheet and list that shows a temperature once now and once after the reactions', async () => {
    const queryClient = new QueryClient()
    const readsOfEach = WHAT_SHOWS_A_TEMPERATURE.map((queryKey) =>
      aDisplayedQuery(queryClient, [...queryKey, 'shown']),
    )
    await vi.runAllTimersAsync()

    readTheTemperaturesAgain(queryClient)
    await vi.runAllTimersAsync()

    expect(readsOfEach.map((reads) => reads())).toEqual(WHAT_SHOWS_A_TEMPERATURE.map(() => 3))
  })
})
