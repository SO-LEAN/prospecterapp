import { Link } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { initials } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Avatar, AvatarFallback } from '@/shared/ui/avatar'
import { Badge } from '@/shared/ui/badge'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { type ContactInList, fullNameOf } from '../queries'
import { ContactReach } from './contact-reach'
import { ContactTags } from './contact-tags'

type Props = { contacts: ContactInList[]; automaticTags: string[] }

const CELL = 'px-3 py-2 align-middle'

const COLUMNS = ['contact', 'organization', 'tags', 'reach'] as const

/**
 * The contacts in a table, one row each: who they are, the organizations they work for, their tags, and how to reach
 * them in one click.
 */
export function ContactsTable({ contacts, automaticTags }: Props) {
  const { t } = useTranslation()

  return (
    <div className="overflow-x-auto rounded-lg border bg-card">
      <table className="w-full text-sm">
        <thead className="text-muted-foreground text-xs uppercase">
          <tr className="border-b">
            {COLUMNS.map((column) => (
              <th key={column} scope="col" className={cn(CELL, 'text-left font-medium')}>
                {t(`contacts.columns.${column}`)}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {contacts.map((contact) => (
            <ContactRow key={contact.id} contact={contact} automaticTags={automaticTags} />
          ))}
        </tbody>
      </table>
    </div>
  )
}

function ContactRow({ contact, automaticTags }: { contact: ContactInList; automaticTags: string[] }) {
  const { t } = useTranslation()
  const name = fullNameOf(contact) || t('contacts.unnamed')

  return (
    <tr className="border-b last:border-b-0 hover:bg-muted/50">
      <td className={CELL}>
        <div className="flex min-w-48 items-center gap-3">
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
                className="truncate font-medium text-primary hover:underline"
              >
                {name}
              </Link>
              <CivilityMark civility={contact.title} />
            </div>
            {contact.jobTitle && <p className="truncate text-muted-foreground text-xs">{contact.jobTitle}</p>}
          </div>
        </div>
      </td>
      <td className={CELL}>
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
      <td className={CELL}>
        <ContactTags name={name} tags={contact.tags} automatic={automaticTags} />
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
