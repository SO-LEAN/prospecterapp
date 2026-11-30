import { useQuery, useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { type ReactNode, useState } from 'react'
import { CardGestures } from '@/app/gestures/card-gestures'
import { type ResultGesture, useGesturesOffered } from '@/app/gestures/gesture-on-the-result'
import { accountQuery } from '@/features/account/queries'
import {
  NoteAnExchangeWithTheOrganization,
  NoteTheExchangeWithTheOrganization,
  OrganizationActivityFeed,
  PlanAnExchangeWithTheOrganization,
  useMayNoteWithTheOrganization,
  useOrganizationFeedStillReading,
} from '@/features/exchanges/components/organization-activity-feed'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import { organizationTimelineQuery } from '@/features/exchanges/queries'
import { AddressSection } from '@/features/organizations/components/address-section'
import { ContactDetailsSection } from '@/features/organizations/components/contact-details-section'
import { ContactsSection } from '@/features/organizations/components/contacts-section'
import { HoldingSection } from '@/features/organizations/components/holding-section'
import { LegalIdentitySection } from '@/features/organizations/components/legal-identity-section'
import { LogoSection } from '@/features/organizations/components/logo-section'
import { ObservationsSection } from '@/features/organizations/components/observations-section'
import { OrganizationBadges } from '@/features/organizations/components/organization-badges'
import { PossibleDuplicates } from '@/features/organizations/components/possible-duplicates'
import { StopProspecting } from '@/features/organizations/components/stop-prospecting'
import {
  contactsToNoteAToDoFor,
  fullNameOf,
  type Organization,
  organizationContactsQuery,
  organizationQuery,
} from '@/features/organizations/queries'
import { OrganizationTags } from '@/features/tags/components/holder-tags'
import { useToDoAfterAnExchangeWithTheOrganization } from '@/features/to-dos/components/to-do-after-an-exchange'
import { ToDoForTheOrganization } from '@/features/to-dos/components/to-do-for-the-organization'
import { OrganizationToDosSection } from '@/features/to-dos/components/to-dos-section'
import { useNoteTheExchangeProposal } from '@/features/to-dos/note-the-exchange'
import { organizationToDosQuery } from '@/features/to-dos/queries'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { placeOf } from '@/shared/lib/address'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { notFoundWhenTheApiSaysSo, uuidParams } from '@/shared/lib/route-params'
import { holidayCalendarOf } from '@/shared/lib/sales-calendar'
import { BackButton } from '@/shared/ui/back-button'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/organizations/$organizationId/')({
  params: uuidParams('organizationId'),
  loader: ({ context, params }) =>
    Promise.all([
      context.queryClient
        .ensureQueryData(organizationQuery(params.organizationId))
        .catch(notFoundWhenTheApiSaysSo)
        .then((organization) => {
          if (organization._links.exchanges) {
            void context.queryClient.prefetchInfiniteQuery(organizationTimelineQuery(organization.id))
          }
          if (organization._links.toDos) {
            void context.queryClient.prefetchQuery(organizationToDosQuery(organization.id))
          }
          return organization
        }),
      ensureSharedQueryData(context.queryClient, accountQuery()),
    ]),
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: OrganizationPage,
})

function OrganizationPage() {
  const { organizationId } = Route.useParams()
  const { data: organization } = useSuspenseQuery(organizationQuery(organizationId))
  const { data: account } = useSuspenseQuery(accountQuery())
  const navigate = useNavigate()
  const name = nameOf(organization)
  const underTheFeed = (
    <>
      <LogoSection organization={organization} />
      <AddressSection organization={organization} start={account.organization.location} />
    </>
  )

  return (
    <div className="space-y-8">
      <BackButton fallback="/organizations" />

      <PageHeader
        title={name}
        description={<OrganizationBadges organization={organization} />}
        actions={
          <>
            {organization._links.exchanges && (
              <OrganizationGestures organization={organization} name={name} />
            )}
            {organization._links.stopProspecting && (
              <StopProspecting
                organization={organization}
                onStopped={() => void navigate({ to: '/organizations', replace: true })}
              />
            )}
          </>
        }
      />
      <PossibleDuplicates organization={organization} />
      {organization._links.tags && <OrganizationTags organizationId={organization.id} />}

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-5">
        <div className="space-y-6 lg:col-span-3">
          {organization._links.exchanges ? (
            <ActivityFeed
              organization={organization}
              name={name}
              holidayCalendar={holidayCalendarOf(account.organization.address)}
            >
              {underTheFeed}
            </ActivityFeed>
          ) : (
            underTheFeed
          )}
        </div>
        <div className="space-y-6 lg:col-span-2">
          <LegalIdentitySection organization={organization} />
          <ContactDetailsSection organization={organization} />
          <ContactsSection organization={organization} />
          <HoldingSection organization={organization} />
          <ObservationsSection organization={organization} />
        </div>
      </div>
    </div>
  )
}

type OfTheOrganization = { organization: Organization; name: string }

/**
 * The gestures at the head of the card, those its timeline and its to-dos offer: logging an exchange, then what follows,
 * planning one, or noting a to-do, each with the organization or one of its contacts.
 */
function OrganizationGestures({ organization, name }: OfTheOrganization) {
  const chosen: Chosen = { kind: 'organization', id: organization.id, name }
  const offered = useGesturesOffered(chosen)
  const [started, setStarted] = useState<ResultGesture | null>(null)
  const { interlocutors, recipients, toDoFor } = useInterlocutorsOf({ organization, name })
  const openedBy = (gesture: ResultGesture) => ({
    open: started === gesture,
    onClose: () => setStarted(null),
  })

  return (
    <>
      <CardGestures offered={offered} onStart={setStarted} />
      <NoteAnExchangeWithTheOrganization
        organizationId={organization.id}
        interlocutors={interlocutors}
        mayPlan={offered.plan}
        toDoFor={organization._links.toDos && toDoFor}
        openedByThePage={openedBy('note')}
      />
      <PlanAnExchangeWithTheOrganization
        organizationId={organization.id}
        interlocutors={interlocutors}
        meetingPlace={placeOf(organization.address)}
        openedByThePage={openedBy('plan')}
      />
      <ToDoForTheOrganization
        organization={started === 'toDo' ? chosen : null}
        recipients={recipients}
        onClose={() => setStarted(null)}
      />
    </>
  )
}

/**
 * Who an exchange or a to-do may be with: the organization or one of its contacts, those who may get a to-do, and the
 * to-do that « Et ensuite ? » offers once an exchange is logged.
 */
function useInterlocutorsOf({ organization, name }: OfTheOrganization) {
  const contacts = useQuery(organizationContactsQuery(organization.id)).data?.items ?? []
  const interlocutors = {
    organization: name,
    contacts: contacts.map((contact) => ({ id: contact.id, name: fullNameOf(contact) })),
  }
  const recipients = { organization: name, contacts: contactsToNoteAToDoFor(contacts) }
  const toDoFor = useToDoAfterAnExchangeWithTheOrganization(organization.id, recipients)

  return { interlocutors, recipients, toDoFor }
}

const nameOf = (organization: Organization) => organization.name || organization.contactDetails.email || ''

type FeedProps = {
  organization: Organization
  name: string
  holidayCalendar: HolidayCalendar
  /** The cards under the feed, shown once it is read, so that they appear where they stay. */
  children: ReactNode
}

/**
 * The organization's activity, at the heart of its card: the exchanges to come, its to-dos, then the past exchanges,
 * those logged with the organization or with one of its contacts. A completed to-do offers to log the exchange it led
 * to, while the past exchanges offer to log one. The feed keeps its skeleton until the to-dos it shows are read too.
 * The cards under it wait for it: a skeleton cannot know the feed's height, so they would move when it arrives.
 */
function ActivityFeed({ organization, name, holidayCalendar, children }: FeedProps) {
  const proposal = useNoteTheExchangeProposal()
  const mayNote = useMayNoteWithTheOrganization(organization.id)
  const { interlocutors, recipients } = useInterlocutorsOf({ organization, name })
  const toDos = useQuery(organizationToDosQuery(organization.id))
  const toDosStillReading = Boolean(organization._links.toDos) && toDos.isPending
  const stillReading = useOrganizationFeedStillReading(organization.id) || toDosStillReading

  return (
    <>
      <OrganizationActivityFeed
        organizationId={organization.id}
        holidayCalendar={holidayCalendar}
        stillReading={toDosStillReading}
        toDos={
          organization._links.toDos && (
            <OrganizationToDosSection
              organizationId={organization.id}
              recipients={recipients}
              onTickedOff={mayNote ? proposal.propose : undefined}
            />
          )
        }
      />
      <NoteTheExchangeWithTheOrganization
        organizationId={organization.id}
        interlocutors={interlocutors}
        personId={proposal.accepted?.contact?.id ?? null}
        open={proposal.accepted !== null}
        onClose={proposal.close}
      />
      {!stillReading && children}
    </>
  )
}
