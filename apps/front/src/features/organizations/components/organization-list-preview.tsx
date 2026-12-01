import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { Mail, Phone, X } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { telUrl } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import { Kbd } from '@/shared/ui/kbd'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { Skeleton } from '@/shared/ui/skeleton'
import { localityOf } from '../locality'
import { type Organization, type OrganizationInList, organizationQuery } from '../queries'
import { Website } from './organization-on-the-web'

type Props = {
  organization: OrganizationInList
  /** What the member can do with the organization. The page that composes the organizations with their gestures gives them. */
  gestures: ReactNode
  /** Where the member stands with the organization. The page that composes the organizations with their exchanges gives it. */
  exchanges: ReactNode
  onClose: () => void
}

const LINK = 'flex min-w-0 items-center gap-2 text-link hover:underline'

/**
 * An organization's preview beside the list. It reads who the organization is and where from the list's row, and the
 * means to reach it from its record. The page gives what the member can do with it and where the member stands with it.
 */
export function OrganizationListPreview({ organization, gestures, exchanges, onClose }: Props) {
  const { t } = useTranslation()
  const { name } = organization

  return (
    <aside
      aria-label={t('organizations.preview.label', { name })}
      className="space-y-4 rounded-card border bg-card p-4 shadow-rest"
    >
      <header className="flex items-center gap-3">
        <OrganizationAvatar
          id={organization.id}
          name={name}
          logoUrl={organization.logo?.smallUrl}
          className="size-10 rounded-chip"
        />
        <div className="min-w-0 flex-1">
          <h2 className="truncate font-display text-card-title">{name}</h2>
          <p className="truncate text-muted-foreground empty:hidden">{localityOf(organization)}</p>
        </div>
        <Button
          variant="ghost"
          size="icon-sm"
          onClick={onClose}
          aria-label={t('organizations.preview.close')}
        >
          <X aria-hidden />
        </Button>
      </header>
      <div className="flex flex-nowrap gap-2 empty:hidden">{gestures}</div>
      <Means id={organization.id} />
      {exchanges}
      <footer className="border-t pt-3">
        <Button variant="outline" size="sm" asChild>
          <Link to="/organizations/$organizationId" params={{ organizationId: organization.id }}>
            {t('organizations.preview.openTheCard')} <Kbd>↵</Kbd>
          </Link>
        </Button>
      </footer>
    </aside>
  )
}

/** The means to reach the organization that its record holds, each written out, once the record is read. */
function Means({ id }: { id: string }) {
  const { data: record } = useQuery(organizationQuery(id))

  if (!record) {
    return (
      <div className="space-y-2">
        <Skeleton className="h-4 w-full" />
        <Skeleton className="h-4 w-2/3" />
      </div>
    )
  }
  return <MeansOf contactDetails={record.contactDetails} />
}

function MeansOf({ contactDetails: { phoneNumber, email, website } }: Pick<Organization, 'contactDetails'>) {
  return (
    <ul className="space-y-1 empty:hidden">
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
      {website && (
        <li>
          <Website site={website} />
        </li>
      )}
    </ul>
  )
}
