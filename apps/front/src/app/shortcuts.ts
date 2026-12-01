import { CAMPAIGN_RUN_SHORTCUTS } from '@/features/campaigns/components/campaign-run'
import { CONTACTS_TABLE_SHORTCUTS } from '@/features/contacts/components/contacts-table'
import { CALENDAR_SHORTCUTS } from '@/features/exchanges/calendar/shortcuts'
import { QUEUE_SHORTCUTS } from '@/features/exchanges/to-process/keys'
import { ORGANIZATIONS_TABLE_SHORTCUTS } from '@/features/organizations/components/organizations-table'
import type { KeyShortcut } from '@/shared/hooks/use-shortcuts'
import { CARD_GESTURES_SHORTCUTS } from './gestures/card-gestures'
import { PLANNING_SHORTCUTS } from './layout/plan-an-exchange'
import type { FileRoutesById } from './routeTree.gen'

/**
 * Every page's own shortcuts, by its route's id. A test checks that no key has two meanings on a page, counting the
 * shell's keys (`GLOBAL_SHORTCUTS`). The help shows the same lists, which their components publish while they are
 * mounted (`useShortcutsShown`).
 */
export const SHORTCUTS_OF_THE_PAGES: Partial<Record<keyof FileRoutesById, readonly KeyShortcut[]>> = {
  '/_app/': [...QUEUE_SHORTCUTS, ...PLANNING_SHORTCUTS],
  '/_app/calendar': CALENDAR_SHORTCUTS,
  '/_app/organizations/': ORGANIZATIONS_TABLE_SHORTCUTS,
  '/_app/contacts/': CONTACTS_TABLE_SHORTCUTS,
  '/_app/organizations/$organizationId/': CARD_GESTURES_SHORTCUTS,
  '/_app/contacts/$contactId/': CARD_GESTURES_SHORTCUTS,
  '/_app/campaigns/$campaignId': CAMPAIGN_RUN_SHORTCUTS,
}
