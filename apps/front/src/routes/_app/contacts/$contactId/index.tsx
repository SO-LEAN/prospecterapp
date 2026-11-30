import { useQuery, useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { CardShortcuts } from '@/app/gestures/card-shortcuts'
import {
  ContactDetailsSection,
  JobTitleSection,
  NameSection,
  OrganizationsSection,
} from '@/features/contacts/components/contact-sections'
import { ForgetContact } from '@/features/contacts/components/forget-contact'
import { PossibleDuplicatesOfContact } from '@/features/contacts/components/possible-duplicates'
import { contactQuery, fullNameOf, organizationsOfContactQuery } from '@/features/contacts/queries'
import { ToAttachBanner } from '@/features/contacts-to-attach/components/to-attach-banner'
import {
  ExchangesSection,
  NoteTheExchangeWithTheContact,
  useMayNoteWithTheContact,
} from '@/features/exchanges/components/contact-activity-feed'
import { NextExchange } from '@/features/exchanges/components/next-exchange'
import { timelineQuery, upcomingQuery } from '@/features/exchanges/queries'
import { ContactTags } from '@/features/tags/components/holder-tags'
import { useToDoAfterAnExchangeWithTheContact } from '@/features/to-dos/components/to-do-after-an-exchange'
import { ContactToDosSection } from '@/features/to-dos/components/to-dos-section'
import { useNoteTheExchangeProposal } from '@/features/to-dos/note-the-exchange'
import { contactToDosQuery } from '@/features/to-dos/queries'
import { notFoundWhenTheApiSaysSo, uuidParams } from '@/shared/lib/route-params'
import { BackButton } from '@/shared/ui/back-button'
import { Badge } from '@/shared/ui/badge'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { CreatedByAnAIBadge } from '@/shared/ui/created-by-an-ai-badge'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/contacts/$contactId/')({
  params: uuidParams('contactId'),
  loader: async ({ context, params }) => {
    const contact = await context.queryClient
      .ensureQueryData(contactQuery(params.contactId))
      .catch(notFoundWhenTheApiSaysSo)
    if (contact._links.exchanges) {
      void context.queryClient.prefetchInfiniteQuery(timelineQuery(contact.id))
      void context.queryClient.prefetchInfiniteQuery(upcomingQuery(contact.id))
    }
    if (contact._links.toDos) {
      void context.queryClient.prefetchQuery(contactToDosQuery(contact.id))
    }
    return contact
  },
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: ContactPage,
})

function ContactPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { contactId } = Route.useParams()
  const { data: contact } = useSuspenseQuery(contactQuery(contactId))
  const organizations = useQuery(organizationsOfContactQuery(contactId))
  const name = fullNameOf(contact) || t('contacts.unnamed')
  const proposal = useNoteTheExchangeProposal()
  const mayNote = useMayNoteWithTheContact(contact.id, Boolean(contact._links.exchanges))
  const toDoAfterAnExchange = useToDoAfterAnExchangeWithTheContact(contact.id, Boolean(contact._links.toDos))

  return (
    <div className="space-y-8">
      <BackButton fallback="/contacts" />
      {contact._links.exchanges && <CardShortcuts chosen={{ kind: 'person', id: contact.id, name }} />}

      <PageHeader
        title={
          <span className="inline-flex max-w-full items-center gap-2">
            <span className="truncate">{name}</span>
            <CivilityMark civility={contact.title} />
          </span>
        }
        description={
          <span className="flex flex-wrap gap-2">
            {contact.jobTitle && <Badge variant="secondary">{contact.jobTitle}</Badge>}
            {contact.masked && <Badge variant="outline">{t('contacts.masked')}</Badge>}
            {contact.createdByAnAI && <CreatedByAnAIBadge />}
            {contact._links.exchanges && <NextExchange contactId={contact.id} />}
          </span>
        }
        actions={
          contact._links.forget && (
            <ForgetContact
              contact={contact}
              onForgotten={() => void navigate({ to: '/contacts', replace: true })}
            />
          )
        }
      />
      {contact.toAttach && (
        <ToAttachBanner
          contactId={contact.id}
          toAttach={contact.toAttach}
          attaching={
            contact._links.proposedOrganization
              ? { name, email: contact.contactDetails.email ?? null }
              : undefined
          }
        />
      )}
      <PossibleDuplicatesOfContact contact={contact} />
      {contact._links.tags && (
        <ContactTags contactId={contact.id} organizations={organizations.data?.items ?? []} />
      )}

      <div key={contact.id} className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <NameSection contact={contact} />
        <JobTitleSection contact={contact} />
        <ContactDetailsSection contact={contact} />
        <OrganizationsSection contact={contact} />
        {contact._links.toDos && (
          <ContactToDosSection
            contactId={contact.id}
            onTickedOff={mayNote ? proposal.propose : undefined}
            className="lg:col-span-2"
          />
        )}
        {contact._links.exchanges && (
          <ExchangesSection
            contactId={contact.id}
            contactName={name}
            mayCatchUpGmail={Boolean(contact._links.reimportGmail)}
            toDo={toDoAfterAnExchange}
            className="lg:col-span-2"
          />
        )}
      </div>
      <NoteTheExchangeWithTheContact
        contactId={contact.id}
        contactName={name}
        open={proposal.accepted !== null}
        onClose={proposal.close}
      />
    </div>
  )
}
