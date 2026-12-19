import { useQuery, useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CardGestures } from '@/app/gestures/card-gestures'
import { type ResultGesture, useGesturesOffered } from '@/app/gestures/gesture-on-the-result'
import { CardNameInTheBreadcrumb } from '@/app/layout/breadcrumb'
import { useRememberTheCard } from '@/app/layout/recently-viewed'
import { ContactMenu } from '@/features/contacts/components/contact-menu'
import { ContactPicture } from '@/features/contacts/components/contact-picture'
import {
  ContactDetailsSection,
  JobTitleSection,
  NameSection,
  OrganizationsSection,
} from '@/features/contacts/components/contact-sections'
import { PossibleDuplicatesOfContact } from '@/features/contacts/components/possible-duplicates'
import {
  type Contact,
  contactQuery,
  fullNameOf,
  organizationsOfContactQuery,
} from '@/features/contacts/queries'
import { ToAttachBanner } from '@/features/contacts-to-attach/components/to-attach-banner'
import {
  ContactActivityFeed,
  NoteAnExchangeWithTheContact,
  NoteTheExchangeWithTheContact,
  PlanAnExchangeWithTheContact,
  useContactFeedStillReading,
  useMayNoteWithTheContact,
} from '@/features/exchanges/components/contact-activity-feed'
import { NextExchange } from '@/features/exchanges/components/next-exchange'
import { timelineQuery, upcomingQuery } from '@/features/exchanges/queries'
import { ContactOpportunities } from '@/features/opportunities/components/card-opportunities'
import { ContactTags } from '@/features/tags/components/holder-tags'
import { useToDoAfterAnExchangeWithTheContact } from '@/features/to-dos/components/to-do-after-an-exchange'
import { ToDoForTheContact } from '@/features/to-dos/components/to-do-for-the-contact'
import { ContactToDosSection } from '@/features/to-dos/components/to-dos-section'
import { useNoteTheExchangeProposal } from '@/features/to-dos/note-the-exchange'
import { contactToDosQuery } from '@/features/to-dos/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useSalesCalendar } from '@/shared/hooks/use-sales-calendar'
import { notFoundWhenTheApiSaysSo, uuidParams } from '@/shared/lib/route-params'
import { Badge } from '@/shared/ui/badge'
import { Card, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { CivilityMark } from '@/shared/ui/civility-mark'
import { CreatedByAnAIBadge } from '@/shared/ui/created-by-an-ai-badge'
import { FeedAndRail, Rail } from '@/shared/ui/feed-and-rail'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { TemperatureBadge } from '@/shared/ui/temperature-badge'

export const Route = createFileRoute('/_app/contacts/$contactId/')({
  params: uuidParams('contactId'),
  loader: async ({ context, params }) => {
    const contact = await ensureSharedQueryData(context.queryClient, contactQuery(params.contactId)).catch(
      notFoundWhenTheApiSaysSo,
    )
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
  staticData: { nameInTheBreadcrumb: TheContactsName },
})

function TheContactsName() {
  const { t } = useTranslation()
  const { contactId } = Route.useParams()
  const { data: contact } = useQuery(contactQuery(contactId))

  return <CardNameInTheBreadcrumb name={contact && (fullNameOf(contact) || t('contacts.unnamed'))} />
}

function ContactPage() {
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { contactId } = Route.useParams()
  const { data: contact } = useSuspenseQuery(contactQuery(contactId))
  const name = fullNameOf(contact) || t('contacts.unnamed')
  useRememberTheCard({ kind: 'person', id: contact.id })
  const rail = <ContactRail contact={contact} />

  return (
    <div className="space-y-8">
      <PageHeader
        media={<ContactPicture contact={contact} name={name} />}
        title={
          <span className="inline-flex max-w-full items-center gap-2">
            <span className="truncate">{name}</span>
            <CivilityMark civility={contact.title} />
          </span>
        }
        description={
          <span className="flex flex-wrap items-center gap-2">
            <TemperatureBadge temperature={contact.temperature} className="text-sm" />
            {contact.jobTitle && <Badge variant="secondary">{contact.jobTitle}</Badge>}
            {contact.masked && <Badge variant="outline">{t('contacts.masked')}</Badge>}
            {contact.createdByAnAI && <CreatedByAnAIBadge />}
            {contact._links.exchanges && <NextExchange contactId={contact.id} />}
          </span>
        }
        actions={
          <>
            {contact._links.exchanges && <ContactGestures contact={contact} name={name} />}
            <ContactMenu
              contact={contact}
              onForgotten={() => void navigate({ to: '/contacts', replace: true })}
            />
          </>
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
          transferring={contact._links.transfer ? { name, transfer: contact._links.transfer } : undefined}
        />
      )}
      <PossibleDuplicatesOfContact contact={contact} />

      <FeedAndRail
        key={contact.id}
        feed={contact._links.exchanges && <ActivityFeed contact={contact} name={name} />}
        rail={contact._links.exchanges ? <AfterTheFeed contact={contact}>{rail}</AfterTheFeed> : rail}
      />
    </div>
  )
}

type OfTheContact = { contact: Contact; name: string }

/**
 * The rail beside the feed: the means to reach the contact, their organizations, their name and civility, their job
 * title, then their tags, each still edited in place.
 */
function ContactRail({ contact }: { contact: Contact }) {
  const { t } = useTranslation()
  const organizations = useQuery(organizationsOfContactQuery(contact.id))

  return (
    <Rail label={t('contacts.rail')}>
      {contact._links.opportunities && (
        <ContactOpportunities
          contact={{ id: contact.id, name: fullNameOf(contact) || t('contacts.unnamed') }}
          organizations={(organizations.data?.items ?? []).map(({ id, name }) => ({ id, name }))}
          openOpportunity={contact._links.openOpportunity}
        />
      )}
      <ContactDetailsSection contact={contact} />
      <OrganizationsSection contact={contact} />
      <NameSection contact={contact} />
      <JobTitleSection contact={contact} />
      {contact._links.tags && (
        <Card>
          <CardHeader>
            <CardTitle>{t('tags.title')}</CardTitle>
          </CardHeader>
          <CardContent>
            <ContactTags contactId={contact.id} organizations={organizations.data?.items ?? []} />
          </CardContent>
        </Card>
      )}
    </Rail>
  )
}

/**
 * Shows what it holds once the feed is read. A skeleton cannot know the feed's height, so what sits under the feed, as
 * the rail does on a narrow screen, would move when the feed arrives.
 */
function AfterTheFeed({ contact, children }: { contact: Contact; children: ReactNode }) {
  return !useFeedStillReading(contact) && children
}

/** The feed is still reading its exchanges, or the to-dos it shows. */
function useFeedStillReading(contact: Contact): boolean {
  const toDosStillReading = useToDosStillReading(contact)

  return useContactFeedStillReading(contact.id) || toDosStillReading
}

/** The contact links their to-dos, which the feed shows, and they are not read yet. */
function useToDosStillReading(contact: Contact): boolean {
  const toDos = useQuery({ ...contactToDosQuery(contact.id), enabled: Boolean(contact._links.toDos) })

  return Boolean(contact._links.toDos) && toDos.isPending
}

/**
 * The gestures in the card's header, those the contact's timeline and to-dos offer: logging an exchange, then what
 * follows, planning one, or noting a to-do.
 */
function ContactGestures({ contact, name }: OfTheContact) {
  const offered = useGesturesOffered({ kind: 'person', id: contact.id, name })
  const [started, setStarted] = useState<ResultGesture | null>(null)
  const toDo = useToDoAfterAnExchangeWithTheContact(contact.id, Boolean(contact._links.toDos))
  const openedBy = (gesture: ResultGesture) => ({
    open: started === gesture,
    onClose: () => setStarted(null),
  })

  return (
    <>
      <CardGestures offered={offered} onStart={setStarted} />
      <NoteAnExchangeWithTheContact
        contactId={contact.id}
        contactName={name}
        mayPlan={offered.plan}
        toDo={toDo}
        openedByThePage={openedBy('note')}
      />
      <PlanAnExchangeWithTheContact
        contactId={contact.id}
        contactName={name}
        openedByThePage={openedBy('plan')}
      />
      <ToDoForTheContact
        contact={started === 'toDo' ? { id: contact.id, name } : null}
        onClose={() => setStarted(null)}
      />
    </>
  )
}

/**
 * The contact's activity, at the heart of their card: the exchanges to come, their to-dos, then the past exchanges. A
 * completed to-do offers to log the exchange it led to, while the timeline offers to log one.
 */
function ActivityFeed({ contact, name }: OfTheContact) {
  const proposal = useNoteTheExchangeProposal()
  const mayNote = useMayNoteWithTheContact(contact.id)
  const toDosStillReading = useToDosStillReading(contact)
  const salesCalendar = useSalesCalendar(new Date())

  return (
    <>
      <ContactActivityFeed
        contactId={contact.id}
        reimportGmail={contact._links.reimportGmail}
        salesCalendar={salesCalendar}
        stillReading={toDosStillReading}
        toDos={
          contact._links.toDos && (
            <ContactToDosSection
              contactId={contact.id}
              onTickedOff={mayNote ? proposal.propose : undefined}
            />
          )
        }
      />
      <NoteTheExchangeWithTheContact
        contactId={contact.id}
        contactName={name}
        open={proposal.accepted !== null}
        onClose={proposal.close}
      />
    </>
  )
}
