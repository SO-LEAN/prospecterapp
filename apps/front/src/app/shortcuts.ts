import { CONTACTS_TABLE_SHORTCUTS } from '@/features/contacts/components/contacts-table'
import type { KeyShortcut } from '@/shared/hooks/use-shortcuts'
import type { FileRoutesById } from './routeTree.gen'

/**
 * Every page's own shortcuts, by the id of its route: the one registry the help reads, and the test that no key has
 * two meanings on a page. A page without shortcuts of its own has only the shell's (`GLOBAL_SHORTCUTS`).
 */
export const SHORTCUTS_OF_THE_PAGES: Partial<Record<keyof FileRoutesById, readonly KeyShortcut[]>> = {
  '/_app/contacts/': CONTACTS_TABLE_SHORTCUTS,
}
