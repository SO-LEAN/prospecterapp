import { useQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { X } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useDebouncedValue } from '@/shared/hooks/use-debounced-value'
import { Badge } from '@/shared/ui/badge'
import { Button } from '@/shared/ui/button'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { ContactAvatar } from '@/shared/ui/contact-avatar'
import {
  Dialog,
  DialogClose,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
  DialogTrigger,
} from '@/shared/ui/dialog'
import { EditableSection } from '@/shared/ui/editable-section'
import { Input } from '@/shared/ui/input'
import { Skeleton } from '@/shared/ui/skeleton'
import { useAddContact, useCollectContact, useRemoveContact } from '../mutations'
import {
  contactCandidatesQuery,
  fullNameOf,
  type Organization,
  type OrganizationContact,
  organizationContactsQuery,
} from '../queries'
import { CollectContactForm } from './collect-contact-form'

/**
 * Renders the one-click ways to reach a contact. The page passes it in, since this feature does not import the contacts
 * feature.
 */
type Reach = (contact: OrganizationContact) => ReactNode

/** The persons prospected in the organization, read from PersonalData (ADR 0041). */
export function ContactsSection({ organization, reach }: { organization: Organization; reach?: Reach }) {
  const { t } = useTranslation()
  const contacts = useQuery(organizationContactsQuery(organization.id))
  const mayCollect = useQuery(contactCandidatesQuery('')).data?._links.collect !== undefined

  return (
    <EditableSection
      title={t('organizations.sections.contacts')}
      editable={mayCollect || Boolean(organization._links.addContact)}
      editInADialog={{
        title: t('organizations.contacts.add'),
        description: t('organizations.contacts.addDescription'),
      }}
      editor={(close) => <ContactAdder organization={organization} mayCollect={mayCollect} onDone={close} />}
    >
      {contacts.isPending && <ContactsSkeleton contactIds={organization.contactIds} />}
      {contacts.data && (
        <ContactList organization={organization} contacts={contacts.data.items} reach={reach} />
      )}
    </EditableSection>
  )
}

/** Lists the organization's contacts once they are read, or says it has none. */
function ContactList({
  organization,
  contacts,
  reach,
}: {
  organization: Organization
  contacts: OrganizationContact[]
  reach?: Reach
}) {
  const { t } = useTranslation()

  if (contacts.length === 0) {
    return <p className="text-muted-foreground">{t('organizations.contacts.none')}</p>
  }

  return (
    <ul aria-label={t('organizations.sections.contacts')} className="divide-y">
      {contacts.map((contact) => (
        <li key={contact.id} className="flex items-start justify-between gap-3 py-2 first:pt-0 last:pb-0">
          <div className="flex min-w-0 items-center gap-2.5">
            <ContactAvatar
              id={contact.id}
              name={fullNameOf(contact)}
              pictureUrl={contact.picture?.smallUrl}
            />
            <div className="min-w-0">
              <div className="flex items-center gap-1.5">
                <Link
                  to="/contacts/$contactId"
                  params={{ contactId: contact.id }}
                  className="font-medium text-primary hover:underline"
                >
                  {fullNameOf(contact) || t('organizations.contacts.unnamed')}
                </Link>
                <CivilityMark civility={contact.title} />
              </div>
              <p className="h-5 truncate text-muted-foreground text-sm">{detailsLineOf(contact)}</p>
            </div>
          </div>
          <div className="flex items-center gap-2">
            {reach?.(contact)}
            {contact.masked && <Badge variant="outline">{t('organizations.contacts.masked')}</Badge>}
            {contact._links.removeFromOrganization && (
              <RemoveContact organization={organization} contact={contact} />
            )}
          </div>
        </li>
      ))}
    </ul>
  )
}

/** The line under a contact's name: its job title and its e-mail, joined so that every contact's row has the same height. */
const detailsLineOf = (contact: OrganizationContact) =>
  [contact.jobTitle, contact.contactDetails.email].filter(Boolean).join(' · ')

/**
 * Holds the place of the contacts the organization lists until they are read, so the cards below do not move. Each
 * placeholder draws a contact's two lines: its name, then its job title and its e-mail. An organization that lists none
 * holds only the place of the line saying so.
 */
function ContactsSkeleton({ contactIds }: { contactIds: string[] }) {
  const { t } = useTranslation()

  return (
    <ul aria-label={t('organizations.sections.contacts')} aria-busy="true" className="divide-y">
      {contactIds.length === 0 ? (
        <li>
          <Skeleton className="h-5 w-48" />
        </li>
      ) : (
        contactIds.map((contactId) => (
          <li key={contactId} className="py-2 first:pt-0 last:pb-0">
            <div className="flex h-10 flex-col justify-around">
              <Skeleton className="h-4 w-40" />
              <Skeleton className="h-4 w-48" />
            </div>
          </li>
        ))
      )}
    </ul>
  )
}

type Adding = 'new' | 'existing'

/**
 * Adds a new contact to the organization, when the contacts list offers to collect one, or one of my contacts who
 * already works elsewhere. Until the member chooses, the editor offers a new contact once the contacts list offers it.
 */
function ContactAdder({
  organization,
  mayCollect,
  onDone,
}: {
  organization: Organization
  mayCollect: boolean
  onDone: () => void
}) {
  const { t } = useTranslation()
  const [chosen, setChosen] = useState<Adding | null>(null)
  const adding = chosen ?? (mayCollect ? 'new' : 'existing')
  const collect = useCollectContact()

  return (
    <div className="space-y-4">
      <fieldset className="flex gap-2">
        <legend className="sr-only">{t('organizations.contacts.add')}</legend>
        {mayCollect && (
          <Button
            type="button"
            size="sm"
            variant={adding === 'new' ? 'secondary' : 'ghost'}
            aria-pressed={adding === 'new'}
            onClick={() => setChosen('new')}
          >
            {t('organizations.contacts.addNew')}
          </Button>
        )}
        {organization._links.addContact && (
          <Button
            type="button"
            size="sm"
            variant={adding === 'existing' ? 'secondary' : 'ghost'}
            aria-pressed={adding === 'existing'}
            onClick={() => setChosen('existing')}
          >
            {t('organizations.contacts.addExisting')}
          </Button>
        )}
      </fieldset>
      {adding === 'new' ? (
        <CollectContactForm
          organizationId={organization.id}
          onCancel={onDone}
          onSubmit={async (body) => {
            await collect.mutateAsync({ body })
            onDone()
          }}
        />
      ) : (
        <ContactPicker organization={organization} onDone={onDone} />
      )}
    </div>
  )
}

/** Removing a contact from its last organization erases the contact, so the member confirms it first. */
function RemoveContact({
  organization,
  contact,
}: {
  organization: Organization
  contact: OrganizationContact
}) {
  const { t } = useTranslation()
  const remove = useRemoveContact()
  const [open, setOpen] = useState(false)
  const name = fullNameOf(contact) || t('organizations.contacts.unnamed')

  const confirm = async () => {
    await remove.mutateAsync({ params: { path: { id: organization.id, personId: contact.id } } })
    setOpen(false)
  }

  return (
    <Dialog open={open} onOpenChange={setOpen}>
      <DialogTrigger asChild>
        <Button variant="ghost" size="sm" aria-label={t('organizations.contacts.remove', { name })}>
          <X />
        </Button>
      </DialogTrigger>
      <DialogContent>
        <DialogHeader>
          <DialogTitle>{t('organizations.contacts.removeTitle', { name })}</DialogTitle>
          <DialogDescription>{t('organizations.contacts.removeDescription')}</DialogDescription>
        </DialogHeader>
        <DialogFooter>
          <DialogClose asChild>
            <Button variant="ghost">{t('common.cancel')}</Button>
          </DialogClose>
          <Button variant="destructive" disabled={remove.isPending} onClick={() => void confirm()}>
            {t('organizations.contacts.removeConfirm')}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}

function ContactPicker({ organization, onDone }: { organization: Organization; onDone: () => void }) {
  const { t } = useTranslation()
  const add = useAddContact()
  const [query, setQuery] = useState('')
  const candidates = useQuery(contactCandidatesQuery(useDebouncedValue(query)))
  const notYetAttached = (candidates.data?.items ?? []).filter(
    (candidate) => !organization.contactIds.includes(candidate.id),
  )

  const addContact = async (personId: string) => {
    await add.mutateAsync({ params: { path: { id: organization.id } }, body: { personId } })
    onDone()
  }

  return (
    <div className="space-y-3">
      <Input
        type="search"
        aria-label={t('organizations.contacts.search')}
        placeholder={t('organizations.contacts.search')}
        value={query}
        onChange={(event) => setQuery(event.target.value)}
        autoFocus
      />
      <ul className="max-h-60 divide-y overflow-auto rounded-lg border">
        {notYetAttached.map((candidate) => (
          <li key={candidate.id}>
            <button
              type="button"
              className="w-full px-3 py-2 text-left hover:bg-accent"
              disabled={add.isPending}
              onClick={() => void addContact(candidate.id)}
            >
              <span className="font-medium">
                {fullNameOf(candidate) || t('organizations.contacts.unnamed')}
              </span>
              {candidate.jobTitle && <span className="text-muted-foreground"> · {candidate.jobTitle}</span>}
            </button>
          </li>
        ))}
      </ul>
      <div className="flex justify-end">
        <Button type="button" variant="ghost" onClick={onDone}>
          {t('common.cancel')}
        </Button>
      </div>
    </div>
  )
}
