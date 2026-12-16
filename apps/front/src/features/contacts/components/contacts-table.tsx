import { Link } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import {
  isOnAControl,
  isOnALink,
  type OnRowGesture,
  PREVIEWED_ROWS_SHORTCUTS,
  type Previewing,
  type Preview as PreviewOfARow,
  type RowGesture,
  usePreviewedRows,
} from '@/shared/hooks/use-previewed-rows'
import { cn } from '@/shared/lib/utils'
import { Badge } from '@/shared/ui/badge'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { ContactAvatar } from '@/shared/ui/contact-avatar'
import { LastExchange } from '@/shared/ui/event/exchange-on-its-day'
import { HeldByMark } from '@/shared/ui/held-by-mark'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { PreviewButton } from '@/shared/ui/preview-button'
import { TemperatureBadge } from '@/shared/ui/temperature-badge'
import { type ContactInList, fullNameOf } from '../queries'
import { ContactReach } from './contact-reach'
import { ContactTags } from './contact-tags'

/**
 * The contact the preview shows, and the handlers that preview another contact, open the previewed contact's card, and
 * close the preview.
 */
export type Preview = PreviewOfARow<ContactInList>

/** What the member does with a contact from their row: note an exchange, plan one, or note a to-do. */
export type ContactGesture = RowGesture

export type OnContactGesture = OnRowGesture<ContactInList>

type Props = { contacts: ContactInList[]; preview: Preview; onGesture: OnContactGesture }

const CELL = 'md:px-3 md:py-2 md:align-middle'

/**
 * On a phone, the organizations, the last exchange, the temperature and the tags go under the contact, in line with its name. The
 * organizations and the tags go there only when there are any.
 */
const UNDER_THE_CONTACT = 'w-full pl-11 max-md:order-last max-md:has-[ul:empty]:hidden md:w-auto'

const COLUMNS = ['contact', 'organization', 'lastExchange', 'temperature', 'tags', 'reach'] as const

/** The keys a row's preview button answers to, as the help lists them: the moves, opening the card, closing the preview. */
export const CONTACTS_TABLE_SHORTCUTS = PREVIEWED_ROWS_SHORTCUTS

/**
 * The contacts in a table, one row each: who they are, the organizations they work for, the last exchange with them,
 * how warm the relation is, their tags, and how to reach them in one click.
 */
export function ContactsTable({ contacts, preview, onGesture }: Props) {
  const { t } = useTranslation()
  const rows = usePreviewedRows(contacts, { preview, onGesture })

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
            <ContactRow key={contact.id} contact={contact} {...rows.rowAt(index)} />
          ))}
        </tbody>
      </table>
    </div>
  )
}

type RowProps = {
  contact: ContactInList
  /** The row the keys act on. */
  active: boolean
  onActivate: () => void
  onPointerEnter: () => void
  /** Chooses the row, as following one of its links does. */
  onChoose: () => void
  previewing: Previewing
}

function ContactRow({ contact, active, onActivate, onPointerEnter, onChoose, previewing }: RowProps) {
  const { t } = useTranslation()
  const name = fullNameOf(contact) || t('contacts.unnamed')

  return (
    <tr
      data-active={active || undefined}
      data-previewed={previewing.previewed || undefined}
      className="flex flex-wrap items-center gap-x-3 gap-y-1 border-b px-3 py-2 transition-colors duration-120 last:border-b-0 data-active:bg-accent/60 data-previewed:bg-accent md:table-row md:p-0"
      onClickCapture={(event) => isOnALink(event) && onChoose()}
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
            {contact.heldBy && <HeldByMark heldBy={contact.heldBy} className="mt-0.5" />}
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
        <LastExchangeWith contact={contact} />
      </td>
      <td className={cn(CELL, UNDER_THE_CONTACT)}>
        <TemperatureBadge temperature={contact.temperature} />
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
        <PreviewButton
          previewing={previewing}
          label={t('contacts.preview.label', { name })}
          tooltip={t('contacts.columns.preview')}
        />
      </td>
    </tr>
  )
}

/** The last exchange done or missed with the contact, or a muted « Aucun échange » when none was. */
function LastExchangeWith({ contact }: { contact: ContactInList }) {
  const { t } = useTranslation()

  if (!contact.lastExchange) return <span className="text-muted-foreground">{t('contacts.noExchange')}</span>

  return <LastExchange exchange={contact.lastExchange} />
}
