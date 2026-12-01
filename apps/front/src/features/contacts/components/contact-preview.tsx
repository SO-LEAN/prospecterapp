import { Link } from '@tanstack/react-router'
import { Mail, Phone, X } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { initials, telUrl } from '@/shared/lib/format'
import { Avatar, AvatarFallback } from '@/shared/ui/avatar'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { Kbd } from '@/shared/ui/kbd'
import { LinkedInLogo } from '@/shared/ui/linkedin-logo'
import { type ContactInList, fullNameOf } from '../queries'
import { LINKEDIN_PROFILE } from './contact-reach'

type Props = {
  contact: ContactInList
  /** What the member can do with the contact. The page that composes the contacts with their gestures gives them. */
  gestures: ReactNode
  /** Where the member stands with the contact. The page that composes the contacts with their exchanges gives it. */
  exchanges: ReactNode
  onClose: () => void
}

const LINK = 'flex min-w-0 items-center gap-2 text-link hover:underline'

/**
 * A contact's preview beside the list, read from the list's row: who they are, what the member can do with them, the
 * organizations they work for, and the means to reach them, then where the member stands with them.
 */
export function ContactPreview({ contact, gestures, exchanges, onClose }: Props) {
  const { t } = useTranslation()
  const name = fullNameOf(contact) || t('contacts.unnamed')

  return (
    <aside
      aria-label={t('contacts.preview.label', { name })}
      className="space-y-4 rounded-card border bg-card p-4 shadow-rest"
    >
      <header className="flex items-center gap-3">
        <Avatar size="lg">
          <AvatarFallback className="bg-primary/10 font-medium text-primary">{initials(name)}</AvatarFallback>
        </Avatar>
        <div className="min-w-0 flex-1">
          <h2 className="truncate font-display text-card-title">{name}</h2>
          {!contact.masked && contact.jobTitle && (
            <p className="truncate text-muted-foreground">{contact.jobTitle}</p>
          )}
        </div>
        <Button variant="ghost" size="icon-sm" onClick={onClose} aria-label={t('contacts.preview.close')}>
          <X aria-hidden />
        </Button>
      </header>
      <div className="flex flex-wrap gap-2 empty:hidden">{gestures}</div>
      <ul className="flex flex-wrap gap-x-3 gap-y-1" aria-label={t('contacts.organizationsOf', { name })}>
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
      {contact.masked ? <Badge variant="outline">{t('contacts.masked')}</Badge> : <Means contact={contact} />}
      {exchanges}
      <footer className="border-t pt-3">
        <Button variant="outline" size="sm" asChild>
          <Link to="/contacts/$contactId" params={{ contactId: contact.id }}>
            {t('contacts.preview.open')} <Kbd>↵</Kbd>
          </Link>
        </Button>
      </footer>
    </aside>
  )
}

/** The means to reach the contact that their details hold, each written out. */
function Means({ contact }: { contact: ContactInList }) {
  const { t } = useTranslation()
  const { phoneNumber, email, links } = contact.contactDetails
  const profile = links.find((link) => link.source === LINKEDIN_PROFILE)

  return (
    <ul className="space-y-1">
      {phoneNumber && (
        <li>
          <a href={telUrl(phoneNumber)} className={LINK}>
            <Phone aria-hidden className="size-4 shrink-0" /> {phoneNumber}
          </a>
        </li>
      )}
      {email && (
        <li>
          <a href={`mailto:${email}`} className={LINK}>
            <Mail aria-hidden className="size-4 shrink-0" /> <span className="truncate">{email}</span>
          </a>
        </li>
      )}
      {profile && (
        <li>
          <a href={profile.address} target="_blank" rel="noreferrer" className={LINK}>
            <LinkedInLogo className="size-4 shrink-0" /> {t('contacts.preview.linkedIn')}
          </a>
        </li>
      )}
    </ul>
  )
}
