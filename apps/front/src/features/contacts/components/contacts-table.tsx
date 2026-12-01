import { Link } from '@tanstack/react-router'
import { PanelRightOpen } from 'lucide-react'
import type { FocusEvent, MouseEvent, Ref } from 'react'
import { useTranslation } from 'react-i18next'
import { useActiveRow } from '@/shared/hooks/use-active-row'
import {
  type KeyShortcut,
  type ShortcutAction,
  shortcutsIn,
  useShortcutsShown,
} from '@/shared/hooks/use-shortcuts'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { ContactAvatar } from '@/shared/ui/contact-avatar'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/shared/ui/tooltip'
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

/** What the member does with a contact from their row: note an exchange, plan one, or note a to-do. */
export type ContactGesture = 'note' | 'plan' | 'toDo'

export type OnContactGesture = (gesture: ContactGesture, contact: ContactInList) => void

type Props = { contacts: ContactInList[]; preview: Preview; onGesture: OnContactGesture }

const CELL = 'md:px-3 md:py-2 md:align-middle'

/** On a phone, the organizations and the tags go under the contact, in line with its name, when there are any. */
const UNDER_THE_CONTACT = 'w-full pl-11 max-md:order-last max-md:has-[ul:empty]:hidden md:w-auto'

const COLUMNS = ['contact', 'organization', 'tags', 'reach'] as const

/** The keys that preview the next or the previous contact. */
const MOVES: Record<string, { step: number; does: ShortcutAction }> = {
  ArrowDown: { step: 1, does: 'nextLine' },
  J: { step: 1, does: 'nextLine' },
  ArrowUp: { step: -1, does: 'previousLine' },
  K: { step: -1, does: 'previousLine' },
}

const OPEN = 'Enter'
const CLOSE = 'Escape'

/** The keys of the gestures on the active row. */
const GESTURES: Record<string, { gesture: ContactGesture; does: ShortcutAction }> = {
  L: { gesture: 'note', does: 'note' },
  P: { gesture: 'plan', does: 'plan' },
  A: { gesture: 'toDo', does: 'toDo' },
}

/** The keys a row's preview button answers to, as the help lists them: the moves, opening the card, closing the preview. */
export const CONTACTS_TABLE_SHORTCUTS: readonly KeyShortcut[] = [
  ...shortcutsIn(MOVES),
  ...shortcutsIn({ [OPEN]: { does: 'previewThenOpen' }, [CLOSE]: { does: 'closePreview' } }),
  ...shortcutsIn(GESTURES),
]

/**
 * A click previews a row the member sees, even partly: the list stays where it is. A key brings the row it moves to
 * into view instead.
 */
const WHERE_THE_LIST_IS: FocusOptions = { preventScroll: true }

/** The keys the table reads. */
const KEYS = [...Object.keys(MOVES), OPEN, CLOSE, ...Object.keys(GESTURES)]

/** The same keys, as `aria-keyshortcuts` names them. */
const PREVIEW_KEYS = CONTACTS_TABLE_SHORTCUTS.flatMap(({ keys }) => keys).join(' ')

/**
 * The contacts in a table, one row each: who they are, the organizations they work for, their tags, and how to reach
 * them in one click.
 */
export function ContactsTable({ contacts, preview, onGesture }: Props) {
  const { t } = useTranslation()
  useShortcutsShown(CONTACTS_TABLE_SHORTCUTS)
  const rows = useActiveRow<HTMLButtonElement>(contacts.length, {
    keys: KEYS,
    focusesTheFirstRow: true,
    follows: contacts.findIndex((contact) => contact.id === preview.previewed),
    onKey: (key, active) => {
      const move = MOVES[key]
      const gesture = GESTURES[key]
      const contact = contacts[active]
      if (move) moveTo(active + move.step)
      else if (key === OPEN && contact) openTheActive(contact, active)
      else if (key === CLOSE) preview.onClose()
      else if (gesture && contact) onGesture(gesture.gesture, contact)
    },
  })
  /** Previews the active contact, or opens their card once the preview shows them. */
  const openTheActive = (contact: ContactInList, active: number) => {
    if (preview.previewed === contact.id) preview.onOpen(contact)
    else previewAt(active)
  }
  /** Activates another row, whose contact the preview shows while it is open. */
  const moveTo = (index: number) => {
    if (preview.previewed) previewAt(index)
    else rows.holderAt(index)?.focus()
  }
  /**
   * Previews the contact of a row, whose button takes the focus, so that the keys act from there. The browser scrolls
   * the button into view, unless the focus options prevent it.
   */
  const previewAt = (index: number, focus?: FocusOptions) => {
    const contact = contacts[index]
    if (!contact) return
    rows.holderAt(index)?.focus(focus)
    preview.onPreview(contact)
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
            <th scope="col" className={CELL}>
              <span className="sr-only">{t('contacts.columns.preview')}</span>
            </th>
          </tr>
        </thead>
        <tbody className="block md:table-row-group">
          {contacts.map((contact, index) => (
            <ContactRow
              key={contact.id}
              contact={contact}
              active={index === rows.active}
              onActivate={() => rows.activate(index)}
              onPointerEnter={() => rows.pointAt(index)}
              previewing={{
                previewed: preview.previewed === contact.id,
                buttonRef: rows.holds(index),
                onPreview: () => previewAt(index, WHERE_THE_LIST_IS),
              }}
            />
          ))}
        </tbody>
      </table>
    </div>
  )
}

/**
 * The preview button's tooltip shows on hover only. The keys move the focus from row to row, where a tooltip would
 * cover the next rows and take Escape from the preview. Its name already says what it does to a screen reader.
 */
const keepTheTooltipClosed = (event: FocusEvent) => event.preventDefault()

/**
 * The tooltip's trigger would give its own slot to the button. The button keeps its slot, which the phone's rule reads
 * to make it a touch target (`app/styles.css`).
 */
const THE_BUTTON_SLOT = { 'data-slot': 'button' }

/** A click on a link or a button of a row does what that control does, and opens no preview. */
const isOnAControl = (event: MouseEvent) =>
  event.target instanceof Element && event.target.closest('a, button') !== null

/** How a row previews its contact: from a click on it, or from its button, which answers the keys. */
type Previewing = {
  previewed: boolean
  buttonRef: Ref<HTMLButtonElement>
  onPreview: () => void
}

type RowProps = {
  contact: ContactInList
  /** The row the keys act on. */
  active: boolean
  onActivate: () => void
  onPointerEnter: () => void
  previewing: Previewing
}

function ContactRow({ contact, active, onActivate, onPointerEnter, previewing }: RowProps) {
  const { t } = useTranslation()
  const name = fullNameOf(contact) || t('contacts.unnamed')

  return (
    <tr
      data-active={active || undefined}
      data-previewed={previewing.previewed || undefined}
      className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-3 py-2 transition-colors duration-120 last:border-b-0 data-active:bg-accent/60 data-previewed:bg-accent md:table-row md:p-0"
      onClick={(event) => !isOnAControl(event) && previewing.onPreview()}
      onFocus={onActivate}
      onPointerEnter={onPointerEnter}
    >
      <td className={cn(CELL, 'min-w-0 flex-1')}>
        <div className="flex items-center gap-3 md:min-w-48">
          <ContactAvatar id={contact.id} name={name} pictureUrl={contact.picture?.smallUrl} />
          <div className="min-w-0">
            <div className="flex min-w-0 items-center gap-1.5">
              <Link
                to="/contacts/$contactId"
                params={{ contactId: contact.id }}
                className="font-medium underline-offset-4 hover:underline md:truncate"
              >
                {name}
              </Link>
              <CivilityMark civility={contact.title} />
            </div>
            {contact.jobTitle && <p className="truncate text-muted-foreground text-xs">{contact.jobTitle}</p>}
          </div>
        </div>
      </td>
      <td className={cn(CELL, UNDER_THE_CONTACT)}>
        <ul className="space-y-0.5" aria-label={t('contacts.organizationsOf', { name })}>
          {contact.organizations.map((organization) => (
            <li key={organization.id} className="flex min-w-0 items-center gap-2">
              <OrganizationAvatar
                id={organization.id}
                name={organization.name}
                logoUrl={organization.logo?.smallUrl}
                className="size-5 rounded-chip border-0 text-[0.5625rem]"
              />
              <Link
                to="/organizations/$organizationId"
                params={{ organizationId: organization.id }}
                className="truncate hover:underline"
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
      <td className={CELL}>
        <Tooltip>
          <TooltipTrigger asChild {...THE_BUTTON_SLOT} onFocus={keepTheTooltipClosed}>
            <Button
              ref={previewing.buttonRef}
              variant="ghost"
              size="icon-sm"
              aria-pressed={previewing.previewed}
              aria-keyshortcuts={PREVIEW_KEYS}
              aria-label={t('contacts.preview.label', { name })}
              onClick={previewing.onPreview}
            >
              <PanelRightOpen aria-hidden />
            </Button>
          </TooltipTrigger>
          <TooltipContent side="left">{t('contacts.columns.preview')}</TooltipContent>
        </Tooltip>
      </td>
    </tr>
  )
}
