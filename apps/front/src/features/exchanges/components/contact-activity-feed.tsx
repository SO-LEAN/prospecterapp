import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { type OrganizationOfContact, organizationsOfContactQuery } from '@/features/contacts/queries'
import type { Link } from '@/shared/api/commands'
import { placeOf } from '@/shared/lib/address'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { cn } from '@/shared/lib/utils'
import { NonWorkingDayMarker } from '@/shared/ui/event/non-working-day-marker'
import { FeedSection, ON_THE_RULE } from '@/shared/ui/feed-section'
import { attachTheFiles, useAttachFiles, useNoteExchange, usePlanExchange } from '../mutations'
import type { Slot } from '../planning'
import {
  type Exchange,
  meetingPlaceQuery,
  type PlannedExchangeInput,
  timelineQuery,
  upcomingQuery,
  useContactTimelineLinks,
  useProspectPlaces,
} from '../queries'
import { toHandleApart } from '../still-to-handle'
import { ActivityFeedCard, ContinuedPart, FeedSkeleton } from './activity-feed'
import { CatchUpGmail } from './catch-up-gmail'
import { ExchangeActions } from './exchange-actions'
import {
  NoteExchangeDialog,
  type OpenedByThePage,
  PlanExchangeDialog,
  ProposedExchangeDialog,
} from './exchange-dialogs'
import { ExchangeLine } from './exchange-line'
import { NoteThenFollowUp, type ToDoForm } from './follow-up'
import { NoteForm } from './note-form'
import { useOpenTheExchange } from './opened-exchange'
import { PlanForm } from './plan-form'

/**
 * The contact's organization an exchange is kept for, as the other timelines name it. The contact is the card's
 * subject: their line names only that organization. Once the contact has left it, the line names no organization.
 */
const organizationKeptFor = (exchange: Exchange, organizations: OrganizationOfContact[]) =>
  organizations.find((organization) => exchange.organizationIds.includes(organization.id))?.name

/** The contact's timeline offers to log an exchange with them. */
export function useMayNoteWithTheContact(contactId: string): boolean {
  const timeline = useInfiniteQuery(timelineQuery(contactId))

  return Boolean(timeline.data?.pages[0]?._links.noteExchange)
}

type ProposedProps = { contactId: string; contactName: string; open: boolean; onClose: () => void }

/** The exchange with the contact that a gesture led to. It is logged now when the member accepts. */
export function NoteTheExchangeWithTheContact({ contactId, contactName, open, onClose }: ProposedProps) {
  const note = useNoteExchange()
  const timeline = useContactTimelineLinks(contactId)
  const attach = useAttachFiles()

  return (
    <ProposedExchangeDialog name={contactName} open={open} onClose={onClose}>
      <NoteForm
        name={contactName}
        onCancel={onClose}
        onSubmit={async (body, _itself, files) => {
          const { noted } = await note.mutateAsync({ contactId, link: timeline?.noteExchange, body })
          onClose()
          attachTheFiles(attach, noted, files)
        }}
      />
    </ProposedExchangeDialog>
  )
}

type FeedProps = {
  contactId: string
  /** The contact's link to catch up the e-mails exchanged with them, when it gives one. */
  reimportGmail?: Link
  /** The public holidays of the account's region, to warn about an exchange planned on a day off. */
  holidayCalendar: HolidayCalendar
  /** The contact's to-dos, between what is to come and what is past. */
  toDos?: ReactNode
  /** The page is still reading what it passes in, such as its to-dos. The feed keeps its skeleton until it is done. */
  stillReading?: boolean
}

/** The feed is still reading its exchanges to come or its past exchanges, and shows its skeleton meanwhile. */
export function useContactFeedStillReading(contactId: string): boolean {
  const past = useInfiniteQuery(timelineQuery(contactId))
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))

  return past.isPending || upcoming.isPending
}

/**
 * The contact's activity, told in one feed: the exchanges to come, the soonest first, then the past ones that nobody
 * handled yet, then their to-dos, then the past exchanges, the most recent first. An exchange planned on a day off
 * says so. Each part loads its next slice by itself once the member reaches its end (ADR 0249). Until all of it has
 * loaded, a skeleton holds its place.
 */
export function ContactActivityFeed({
  contactId,
  reimportGmail,
  holidayCalendar,
  toDos,
  stillReading,
}: FeedProps) {
  const { t } = useTranslation()
  const timeline = useInfiniteQuery(timelineQuery(contactId))
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))

  if (stillReading || !timeline.data || !upcoming.data) {
    return <FeedSkeleton />
  }
  const { toHandle, handled: past } = toHandleApart(
    timeline.data.pages.flatMap((slice) => slice.items),
    (exchange) => exchange,
  )
  const toCome = upcoming.data.pages.flatMap((slice) => slice.items)

  return (
    <ActivityFeedCard
      actions={reimportGmail && <CatchUpGmail contactId={contactId} reimportGmail={reimportGmail} />}
    >
      {toCome.length > 0 && (
        <FeedSection title={t('exchanges.upcoming')}>
          <ContinuedPart slices={upcoming} loaded={toCome.length}>
            <Lines
              contactId={contactId}
              label={t('exchanges.upcoming')}
              exchanges={toCome}
              notice={(exchange) => (
                <NonWorkingDayMarker moment={exchange.occurredAt} calendar={holidayCalendar} />
              )}
            />
          </ContinuedPart>
        </FeedSection>
      )}
      {toHandle.length > 0 && (
        <FeedSection title={t('exchanges.toHandle')}>
          <Lines contactId={contactId} label={t('exchanges.toHandle')} exchanges={toHandle} />
        </FeedSection>
      )}
      {toDos}
      <FeedSection title={t('exchanges.past')}>
        {past.length === 0 && (
          <p className={cn('text-muted-foreground', ON_THE_RULE)}>{t('exchanges.none')}</p>
        )}
        <ContinuedPart slices={timeline} loaded={past.length}>
          <Lines contactId={contactId} label={t('exchanges.past')} exchanges={past} />
        </ContinuedPart>
      </FeedSection>
    </ActivityFeedCard>
  )
}

type LinesProps = {
  contactId: string
  label: string
  exchanges: Exchange[]
  /** What the line warns about, beside its markers. */
  notice?: (exchange: Exchange) => ReactNode
}

/** Each exchange on the line every timeline shares, with the gestures its links offer. A click opens its panel. */
function Lines({ contactId, label, exchanges, notice }: LinesProps) {
  const open = useOpenTheExchange()
  const organizations = useQuery(organizationsOfContactQuery(contactId)).data?.items ?? []

  return (
    <ol aria-label={label}>
      {exchanges.map((exchange) => (
        <li key={exchange.id}>
          <ExchangeLine
            exchange={exchange}
            organization={organizationKeptFor(exchange, organizations)}
            notice={notice?.(exchange)}
            onOpen={() => open(exchange.id)}
            gesturesOnHover
            onTheTimeline
            actions={
              <ExchangeActions exchange={exchange} onOpen={(startWith) => open(exchange.id, startWith)} />
            }
          />
        </li>
      ))}
    </ol>
  )
}

type GestureProps = {
  contactId: string
  contactName: string
  /** The page opens the dialog from its gesture in the card's header. */
  openedByThePage: OpenedByThePage
}

/** Plans an exchange with the contact, at their organization's address when it is a meeting. */
export function PlanAnExchangeWithTheContact({ contactId, contactName, openedByThePage }: GestureProps) {
  const plan = usePlanExchange(contactId)
  const timeline = useContactTimelineLinks(contactId)

  return (
    <PlanExchangeDialog name={contactName} openedByThePage={openedByThePage}>
      {(close) => (
        <ContactPlanForm
          contactId={contactId}
          onCancel={close}
          onSubmit={async (body) => {
            await plan.mutateAsync({ link: timeline?.planExchange, body })
            close()
          }}
        />
      )}
    </PlanExchangeDialog>
  )
}

type NoteProps = GestureProps & {
  mayPlan: boolean
  /** The form of a to-do for the contact, which « Et ensuite ? » offers once an exchange is logged. */
  toDo?: ToDoForm
}

/** Logs an exchange with the contact, then asks what comes next. */
export function NoteAnExchangeWithTheContact({
  contactId,
  contactName,
  mayPlan,
  toDo,
  openedByThePage,
}: NoteProps) {
  const note = useNoteExchange()
  const plan = usePlanExchange(contactId)
  const attach = useAttachFiles()
  const timeline = useContactTimelineLinks(contactId)
  const prospectPlaces = useProspectPlaces({ kind: 'person', id: contactId })

  return (
    <NoteExchangeDialog name={contactName} openedByThePage={openedByThePage}>
      {(close, planTheFollowUp, addAToDo) => (
        <NoteThenFollowUp
          name={contactName}
          onPlanning={planTheFollowUp}
          onAddingAToDo={addAToDo}
          toDoFor={() => toDo}
          close={close}
          prospectPlaces={prospectPlaces}
          note={async (body, _itself, files) => {
            const { noted } = await note.mutateAsync({ contactId, link: timeline?.noteExchange, body })
            attachTheFiles(attach, noted, files)
          }}
          plan={mayPlan ? (body) => plan.mutateAsync({ link: timeline?.planExchange, body }) : undefined}
        />
      )}
    </NoteExchangeDialog>
  )
}

type ContactPlanFormProps = {
  contactId: string
  onSubmit: (exchange: PlannedExchangeInput) => Promise<unknown>
  onCancel: () => void
  slot?: Slot
}

/** Plans once the place to meet the contact is known. That place is their organization's address, read when planning. */
export function ContactPlanForm({ contactId, onSubmit, onCancel, slot }: ContactPlanFormProps) {
  const meetingPlace = useQuery(meetingPlaceQuery(contactId))
  const prospectPlaces = useProspectPlaces({ kind: 'person', id: contactId })

  if (meetingPlace.isPending) {
    return null
  }

  return (
    <PlanForm
      proposedPlace={placeOf(meetingPlace.data?.address)}
      prospectPlaces={prospectPlaces}
      slot={slot}
      onSubmit={onSubmit}
      onCancel={onCancel}
    />
  )
}
