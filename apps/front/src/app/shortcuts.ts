import { CAMPAIGN_RUN_SHORTCUTS } from '@/features/campaigns/components/campaign-run'
import { CONTACTS_TABLE_SHORTCUTS } from '@/features/contacts/components/contacts-table'
import { CALENDAR_SHORTCUTS } from '@/features/exchanges/calendar/shortcuts'
import { QUEUE_SHORTCUTS } from '@/features/exchanges/to-process/keys'
import { ORGANIZATIONS_TABLE_SHORTCUTS } from '@/features/organizations/components/organizations-table'
import type { KeyShortcut } from '@/shared/hooks/use-shortcuts'
import { CARD_SHORTCUTS } from './gestures/card-shortcuts'
import type { FileRoutesById } from './routeTree.gen'

/**
 * Every page's own shortcuts, by the id of its route: the one registry the help reads, and the test that no key has
 * two meanings on a page. A page without shortcuts of its own has only the shell's (`GLOBAL_SHORTCUTS`).
 */
export const SHORTCUTS_OF_THE_PAGES: Partial<Record<keyof FileRoutesById, readonly KeyShortcut[]>> = {
  '/_app/': QUEUE_SHORTCUTS,
  '/_app/calendar': CALENDAR_SHORTCUTS,
  '/_app/organizations/': ORGANIZATIONS_TABLE_SHORTCUTS,
  '/_app/contacts/': CONTACTS_TABLE_SHORTCUTS,
  '/_app/organizations/$organizationId/': CARD_SHORTCUTS,
  '/_app/contacts/$contactId/': CARD_SHORTCUTS,
  '/_app/campaigns/$campaignId': CAMPAIGN_RUN_SHORTCUTS,
}
