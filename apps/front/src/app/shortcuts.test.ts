import { describe, expect, it } from 'vitest'
import { conflictsIn } from '@/shared/hooks/use-shortcuts'
import { LANGUAGES } from '@/shared/i18n/language'
import { GLOBAL_SHORTCUTS } from './layout/global-shortcuts'
import { shortcutsOfThePages } from './shortcuts'

/** The registry of the shortcuts: every page's, and no key with two meanings on a page. */

describe('the shortcuts of the pages', () => {
  it('know every page that has keys of its own', () => {
    expect(Object.keys(shortcutsOfThePages('fr'))).toEqual([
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
    expect(shortcutsOfThePages('fr')['/_app/']).toContainEqual({ keys: ['P'], does: 'plan' })
  })

  it('give no key two meanings on the pages without keys of their own', () => {
    expect(conflictsIn(GLOBAL_SHORTCUTS)).toEqual([])
  })

  it.each(
    LANGUAGES.flatMap((language) =>
      Object.entries(shortcutsOfThePages(language)).map(
        ([page, ofThePage]) => [language, page, ofThePage] as const,
      ),
    ),
  )('give no key two meanings in %s on %s', (_, __, ofThePage) => {
    expect(conflictsIn([...GLOBAL_SHORTCUTS, ...(ofThePage ?? [])])).toEqual([])
  })
})
