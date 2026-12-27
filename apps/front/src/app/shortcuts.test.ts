import { describe, expect, it } from 'vitest'
import { conflictsIn } from '@/shared/hooks/use-shortcuts'
import { GLOBAL_SHORTCUTS } from './layout/global-shortcuts'
import { SHORTCUTS_OF_THE_PAGES } from './shortcuts'

/** The registry of the shortcuts: every page's, and no key with two meanings on a page. */

describe('the shortcuts of the pages', () => {
  it('know every page that has keys of its own', () => {
    expect(Object.keys(SHORTCUTS_OF_THE_PAGES)).toEqual([
      '/_app/',
      '/_app/calendar',
      '/_app/organizations/',
      '/_app/contacts/',
      '/_app/organizations/$organizationId/',
      '/_app/contacts/$contactId/',
      '/_app/campaigns/$campaignId',
    ])
  })

  it('count « Planifier » among the keys of « Aujourd’hui »', () => {
    expect(SHORTCUTS_OF_THE_PAGES['/_app/']).toContainEqual({ keys: ['P'], does: 'plan' })
  })

  it('give no key two meanings on the pages without keys of their own', () => {
    expect(conflictsIn(GLOBAL_SHORTCUTS)).toEqual([])
  })

  it.each(Object.entries(SHORTCUTS_OF_THE_PAGES))('give no key two meanings on %s', (_, ofThePage) => {
    expect(conflictsIn([...GLOBAL_SHORTCUTS, ...(ofThePage ?? [])])).toEqual([])
  })
})
