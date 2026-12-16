import { useQuery, useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { CardGestures } from '@/app/gestures/card-gestures'
import { type ResultGesture, useGesturesOffered } from '@/app/gestures/gesture-on-the-result'
import { CardNameInTheBreadcrumb } from '@/app/layout/breadcrumb'
import { useRememberTheCard } from '@/app/layout/recently-viewed'
import { accountQuery } from '@/features/account/queries'
import { ContactReach } from '@/features/contacts/components/contact-reach'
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
import { OrganizationOpportunities } from '@/features/opportunities/components/card-opportunities'
import { AddressSection } from '@/features/organizations/components/address-section'
import { ContactDetailsSection } from '@/features/organizations/components/contact-details-section'
import { ContactsSection } from '@/features/organizations/components/contacts-section'
import { HoldingSection } from '@/features/organizations/components/holding-section'
import { LegalIdentitySection } from '@/features/organizations/components/legal-identity-section'
import { ObservationsSection } from '@/features/organizations/components/observations-section'
import { OrganizationBadges } from '@/features/organizations/components/organization-badges'
import { OrganizationLogo } from '@/features/organizations/components/organization-logo'
import { OrganizationMenu } from '@/features/organizations/components/organization-menu'
import { PossibleDuplicates } from '@/features/organizations/components/possible-duplicates'
import {
  contactsToNoteAToDoFor,
  fullNameOf,
  nameOfTheOrganization,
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
import { FeedAndRail, Rail } from '@/shared/ui/feed-and-rail'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { LandOnTheLinkedSection } from '@/shared/ui/land-on-the-linked-section'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/organizations/$organizationId/')({
  params: uuidParams('organizationId'),
  loader: ({ context, params }) =>
    Promise.all([
      ensureSharedQueryData(context.queryClient, organizationQuery(params.organizationId))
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
  staticData: { nameInTheBreadcrumb: TheOrganizationsName },
})

function TheOrganizationsName() {
  const { organizationId } = Route.useParams()
  const { data: organization } = useQuery(organizationQuery(organizationId))

  return <CardNameInTheBreadcrumb name={organization && nameOfTheOrganization(organization)} />
}

function OrganizationPage() {
  const { organizationId } = Route.useParams()
  const { data: organization } = useSuspenseQuery(organizationQuery(organizationId))
  const { data: account } = useSuspenseQuery(accountQuery())
  const navigate = useNavigate()
  const { t } = useTranslation()
  const name = nameOfTheOrganization(organization)
  useRememberTheCard({ kind: 'organization', id: organization.id })
  const rail = (
    <Rail label={t('organizations.rail')}>
      {organization._links.opportunities && (
        <OrganizationOpportunities
          organization={{ id: organization.id, name }}
          openOpportunity={organization._links.openOpportunity}
        />
      )}
      <ContactsSection organization={organization} reach={(contact) => <ContactReach contact={contact} />} />
      <ContactDetailsSection organization={organization} />
      <LegalIdentitySection organization={organization} />
      <AddressSection organization={organization} start={account.organization.location} />
      <HoldingSection organization={organization} />
      <ObservationsSection organization={organization} />
    </Rail>
  )

  return (
    <div className="space-y-8">
      <PageHeader
        media={<OrganizationLogo organization={organization} />}
        title={name}
        description={<OrganizationBadges organization={organization} />}
        actions={
          <>
            {organization._links.exchanges && (
              <OrganizationGestures organization={organization} name={name} />
            )}
            <OrganizationMenu
              organization={organization}
              onStopped={() => void navigate({ to: '/organizations', replace: true })}
            />
          </>
        }
      />
      <PossibleDuplicates organization={organization} />
      {organization._links.tags && <OrganizationTags organizationId={organization.id} />}

      <FeedAndRail
        feed={
          organization._links.exchanges && (
            <ActivityFeed
              organization={organization}
              name={name}
              holidayCalendar={holidayCalendarOf(account.organization.address)}
            />
          )
        }
        rail={
          organization._links.exchanges ? (
            <AfterTheFeed organization={organization}>{rail}</AfterTheFeed>
          ) : (
            rail
          )
        }
      />
    </div>
  )
}

/**
 * Shows what it holds once the feed is read, then lands on the section its link names. A skeleton cannot know the
 * feed's height, so what sits under the feed, as the rail does on a narrow screen, would move when the feed arrives.
 */
function AfterTheFeed({ organization, children }: { organization: Organization; children: ReactNode }) {
  return (
    !useFeedStillReading(organization) && (
      <>
        {children}
        <LandOnTheLinkedSection />
      </>
    )
  )
}

/** The feed is still reading its exchanges, or the to-dos it shows. */
function useFeedStillReading(organization: Organization): boolean {
  const toDosStillReading = useToDosStillReading(organization)

  return useOrganizationFeedStillReading(organization.id) || toDosStillReading
}

/** The organization links its to-dos, which the feed shows, and they are not read yet. */
function useToDosStillReading(organization: Organization): boolean {
  const toDos = useQuery(organizationToDosQuery(organization.id))

  return Boolean(organization._links.toDos) && toDos.isPending
}

type OfTheOrganization = { organization: Organization; name: string }

/**
 * The gestures in the card's header, those its timeline and its to-dos offer: logging an exchange, then what follows,
 * planning one, or noting a to-do, each with the organization or one of its contacts.
 */
function OrganizationGestures({ organization, name }: OfTheOrganization) {
  const chosen: Chosen = { kind: 'organization', id: organization.id, name }
  const offered = useGesturesOffered(chosen)
  const [started, setStarted] = useState<ResultGesture | null>(null)
  const { interlocutors, recipients } = useInterlocutorsOf({ organization, name })
  const toDoFor = useToDoAfterAnExchangeWithTheOrganization(organization.id, recipients)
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
 * Who an exchange may be with, the organization or one of its contacts, and who may get a to-do: the organization and
 * the contacts who accept one.
 */
function useInterlocutorsOf({ organization, name }: OfTheOrganization) {
  const contacts = useQuery(organizationContactsQuery(organization.id)).data?.items ?? []
  const interlocutors = {
    organization: name,
    contacts: contacts.map((contact) => ({ id: contact.id, name: fullNameOf(contact) })),
  }
  const recipients = { organization: name, contacts: contactsToNoteAToDoFor(contacts) }

  return { interlocutors, recipients }
}

type FeedProps = {
  organization: Organization
  name: string
  holidayCalendar: HolidayCalendar
}

/**
 * The organization's activity, at the heart of its card: the exchanges to come, its to-dos, then the past exchanges,
 * those logged with the organization or with one of its contacts. A completed to-do offers to log the exchange it led
 * to, while the past exchanges offer to log one. The feed keeps its skeleton until the to-dos it shows are read too.
 */
function ActivityFeed({ organization, name, holidayCalendar }: FeedProps) {
  const proposal = useNoteTheExchangeProposal()
  const mayNote = useMayNoteWithTheOrganization(organization.id)
  const { interlocutors, recipients } = useInterlocutorsOf({ organization, name })
  const toDosStillReading = useToDosStillReading(organization)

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
    </>
  )
}
