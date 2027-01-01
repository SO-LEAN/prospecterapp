import { CAMPAIGN_RUN_SHORTCUTS } from '@/features/campaigns/components/campaign-run'
import { CONTACTS_TABLE_SHORTCUTS } from '@/features/contacts/components/contacts-table'
import { CALENDAR_SHORTCUTS } from '@/features/exchanges/calendar/shortcuts'
import { QUEUE_SHORTCUTS } from '@/features/exchanges/to-process/keys'
import { ORGANIZATIONS_TABLE_SHORTCUTS } from '@/features/organizations/components/organizations-table'
import type { KeyShortcut } from '@/shared/hooks/use-shortcuts'
import type { Language } from '@/shared/i18n/language'
import { CARD_GESTURES_SHORTCUTS } from './gestures/card-gestures'
import { PLANNING_SHORTCUTS } from './layout/plan-an-exchange'
import type { FileRoutesById } from './routeTree.gen'

export const shortcutsOfThePages = (
  language: Language,
): Partial<Record<keyof FileRoutesById, readonly KeyShortcut[]>> => ({
  '/_app/': [...QUEUE_SHORTCUTS, ...PLANNING_SHORTCUTS],
  '/_app/calendar': CALENDAR_SHORTCUTS[language],
  '/_app/organizations/': ORGANIZATIONS_TABLE_SHORTCUTS,
  '/_app/contacts/': CONTACTS_TABLE_SHORTCUTS,
  '/_app/organizations/$organizationId/': CARD_GESTURES_SHORTCUTS,
  '/_app/contacts/$contactId/': CARD_GESTURES_SHORTCUTS,
  '/_app/campaigns/$campaignId': CAMPAIGN_RUN_SHORTCUTS,
})
