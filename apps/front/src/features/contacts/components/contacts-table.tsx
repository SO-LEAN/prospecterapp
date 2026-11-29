import { Link } from '@tanstack/react-router'
import { PanelRightOpen } from 'lucide-react'
import { type KeyboardEvent, type MouseEvent, type Ref, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import {
  type KeyShortcut,
  NO_SHORTCUTS,
  type ShortcutAction,
  shortcutsIn,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { initials } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Avatar, AvatarFallback } from '@/shared/ui/avatar'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { type ContactInList, fullNameOf } from '../queries'
import { ContactReach } from './contact-reach'
import { ContactTags } from './contact-tags'

/**
 * The contact the preview shows, and the handlers that preview another contact, open the previewed contact's card, and
 * close the preview.
 */
export type Preview = {
  previewed: string | null
  onPreview: (contact: ContactInList) => void
  onOpen: (contact: ContactInList) => void
  onClose: () => void
}

type Props = { contacts: ContactInList[]; preview?: Preview }

const CELL = 'md:px-3 md:py-2 md:align-middle'

/** On a phone, the organizations and the tags go under the contact, in line with its name, when there are any. */
const UNDER_THE_CONTACT = 'w-full pl-11 max-md:order-last max-md:has-[ul:empty]:hidden md:w-auto'

const COLUMNS = ['contact', 'organization', 'tags', 'reach'] as const

/** The keys that preview the next or the previous contact. */
const MOVES: Record<string, { step: number; does: ShortcutAction }> = {
  ArrowDown: { step: 1, does: 'nextLine' },
  ArrowUp: { step: -1, does: 'previousLine' },
}

const OPEN = 'Enter'
const CLOSE = 'Escape'

/** The keys a row's preview button answers to, as the help lists them: the moves, opening the card, closing the preview. */
export const CONTACTS_TABLE_SHORTCUTS: readonly KeyShortcut[] = [
  ...shortcutsIn(MOVES),
  ...shortcutsIn({ [OPEN]: { does: 'open' }, [CLOSE]: { does: 'closePreview' } }),
]

/** The same keys, as `aria-keyshortcuts` names them. */
const PREVIEW_KEYS = CONTACTS_TABLE_SHORTCUTS.flatMap(({ keys }) => keys).join(' ')

/**
 * The contacts in a table, one row each: who they are, the organizations they work for, their tags, and how to reach
 * them in one click.
 */
export function ContactsTable({ contacts, preview }: Props) {
  const { t } = useTranslation()
  useShortcutsShown(preview ? CONTACTS_TABLE_SHORTCUTS : NO_SHORTCUTS)
  const buttons = useRef<(HTMLButtonElement | null)[]>([])
  /** Previews the contact of a row, whose button takes the focus, so that the keys act from there. */
  const previewAt = (index: number) => {
    const contact = contacts[index]
    if (!contact) return
    buttons.current[index]?.focus()
    preview?.onPreview(contact)
  }
  const onKeyDown = (event: KeyboardEvent, index: number) => {
    const move = MOVES[event.key]
    const contact = contacts[index]
    if (move) {
      event.preventDefault()
      previewAt(index + move.step)
    } else if (event.key === OPEN && contact) {
      event.preventDefault()
      preview?.onOpen(contact)
    } else if (event.key === CLOSE) {
      preview?.onClose()
    }
  }

  return (
    <div className="overflow-x-auto rounded-lg border bg-card">
      <table className="block w-full text-sm md:table">
        <thead className="text-muted-foreground text-xs uppercase max-md:sr-only">
          <tr className="border-b">
            {COLUMNS.map((column) => (
              <th key={column} scope="col" className={cn(CELL, 'text-left font-medium')}>
                {t(`contacts.columns.${column}`)}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="block md:table-row-group">
          {contacts.map((contact, index) => (
            <ContactRow
              key={contact.id}
              contact={contact}
              previewing={
                preview && {
                  previewed: preview.previewed === contact.id,
                  buttonRef: (button) => {
                    buttons.current[index] = button
                  },
                  onPreview: () => previewAt(index),
                  onKeyDown: (event) => onKeyDown(event, index),
                }
              }
            />
          ))}
        </tbody>
      </table>
    </div>
  )
}

/** A click on a link or a button of a row does what that control does, and opens no preview. */
const isOnAControl = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a, button') !== null

/** How a row previews its contact: from a click on it, or from its button, which answers the keys. */
type Previewing = {
  previewed: boolean
  buttonRef: Ref<HTMLButtonElement>
  onPreview: () => void
  onKeyDown: (event: KeyboardEvent) => void
}

type RowProps = { contact: ContactInList; previewing?: Previewing }

function ContactRow({ contact, previewing }: RowProps) {
  const { t } = useTranslation()
  const name = fullNameOf(contact) || t('contacts.unnamed')

  return (
    <tr
      data-previewed={previewing?.previewed || undefined}
      className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-3 py-2 last:border-b-0 hover:bg-muted/50 data-previewed:bg-accent md:table-row md:p-0"
      onClick={(event) => !isOnAControl(event) && previewing?.onPreview()}
    >
      <td className={cn(CELL, 'min-w-0 flex-1')}>
        <div className="flex items-center gap-3 md:min-w-48">
          <Avatar>
            <AvatarFallback className="bg-primary/10 font-medium text-primary text-xs">
              {initials(name)}
            </AvatarFallback>
          </Avatar>
          <div className="min-w-0">
            <div className="flex min-w-0 items-center gap-1.5">
              <Link
                to="/contacts/$contactId"
                params={{ contactId: contact.id }}
                className="font-medium text-primary hover:underline md:truncate"
              >
                {name}
              </Link>
              <CivilityMark civility={contact.title} />
              {previewing && (
                <Button
                  ref={previewing.buttonRef}
                  variant="ghost"
                  size="icon-sm"
                  aria-pressed={previewing.previewed}
                  aria-keyshortcuts={PREVIEW_KEYS}
                  aria-label={t('contacts.preview.label', { name })}
                  onClick={previewing.onPreview}
                  onKeyDown={previewing.onKeyDown}
                >
                  <PanelRightOpen aria-hidden />
                </Button>
              )}
            </div>
            {contact.jobTitle && <p className="truncate text-muted-foreground text-xs">{contact.jobTitle}</p>}
          </div>
        </div>
      </td>
      <td className={cn(CELL, UNDER_THE_CONTACT)}>
        <ul className="space-y-0.5" aria-label={t('contacts.organizationsOf', { name })}>
          {contact.organizations.map((organization) => (
            <li key={organization.id}>
              <Link
                to="/organizations/$organizationId"
                params={{ organizationId: organization.id }}
                className="hover:underline"
              >
                {organization.name}
              </Link>
            </li>
          ))}
        </ul>
      </td>
      <td className={cn(CELL, UNDER_THE_CONTACT)}>
        <ContactTags name={name} tags={contact.tags} organizations={contact.organizations} />
      </td>
      <td className={CELL}>
        {contact.masked ? (
          <Badge variant="outline">{t('contacts.masked')}</Badge>
        ) : (
          <ContactReach contact={contact} />
        )}
      </td>
    </tr>
  )
}
