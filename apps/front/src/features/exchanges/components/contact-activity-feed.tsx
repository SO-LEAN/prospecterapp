import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { type OrganizationOfContact, organizationsOfContactQuery } from '@/features/contacts/queries'
import { placeOf } from '@/shared/lib/address'
import { FeedSection } from '@/shared/ui/feed-section'
import { attachTheFiles, useAttachFiles, useNoteExchange, usePlanExchange } from '../mutations'
import type { Slot } from '../planning'
import {
  type Exchange,
  meetingPlaceQuery,
  type PlannedExchangeInput,
  timelineQuery,
  upcomingQuery,
} from '../queries'
import { ActivityFeedCard, FeedSkeleton, SeeMore } from './activity-feed'
import { CatchUpGmail } from './catch-up-gmail'
import { ExchangeActions } from './exchange-actions'
import { ExchangeLine } from './exchange-line'
import { NoteThenFollowUp, type ToDoForm } from './follow-up'
import { NoteForm } from './note-form'
import { useOpenTheExchange } from './opened-exchange'
import { PlanForm } from './plan-form'
import {
  NoteExchangeDialog,
  type OpenedByThePage,
  PlanExchangeDialog,
  ProposedExchangeDialog,
  TimelineCard,
} from './timeline-card'

type Props = {
  contactId: string
  contactName: string
  /** The contact gives the link to catch up the e-mails exchanged with them. */
  mayCatchUpGmail?: boolean
  /** The form of a to-do for the contact, which « Et ensuite ? » offers once an exchange is logged. */
  toDo?: ToDoForm
  className?: string
}

/**
 * The contact's organization an exchange is kept for, as the other timelines name it. The contact is the card's
 * subject: their line names only that organization. Once the contact has left it, the line names no organization.
 */
const organizationKeptFor = (exchange: Exchange, organizations: OrganizationOfContact[]) =>
  organizations.find((organization) => exchange.organizationIds.includes(organization.id))?.name

/** The contact's timeline offers to log an exchange with them. It is read only while the contact links it. */
export function useMayNoteWithTheContact(contactId: string, linked: boolean): boolean {
  const timeline = useInfiniteQuery({ ...timelineQuery(contactId), enabled: linked })

  return Boolean(timeline.data?.pages[0]?._links.noteExchange)
}

type ProposedProps = { contactId: string; contactName: string; open: boolean; onClose: () => void }

/** The exchange with the contact that a gesture led to. It is logged now when the member accepts. */
export function NoteTheExchangeWithTheContact({ contactId, contactName, open, onClose }: ProposedProps) {
  const note = useNoteExchange()
  const attach = useAttachFiles()

  return (
    <ProposedExchangeDialog name={contactName} open={open} onClose={onClose}>
      <NoteForm
        name={contactName}
        onCancel={onClose}
        onSubmit={async (body, _itself, files) => {
          const { noted } = await note.mutateAsync({ contactId, body })
          onClose()
          attachTheFiles(attach, noted, files)
        }}
      />
    </ProposedExchangeDialog>
  )
}

type FeedProps = {
  contactId: string
  /** The contact gives the link to catch up the e-mails exchanged with them. */
  mayCatchUpGmail?: boolean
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
 * The contact's activity, told in one feed: the exchanges to come, the soonest first, then their to-dos, then the past
 * exchanges, the most recent first. Each part loads more on demand, by « Voir plus ». Until all of it has loaded, a
 * skeleton holds its place.
 */
export function ContactActivityFeed({ contactId, mayCatchUpGmail = false, toDos, stillReading }: FeedProps) {
  const { t } = useTranslation()
  const timeline = useInfiniteQuery(timelineQuery(contactId))
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))

  if (stillReading || !timeline.data || !upcoming.data) {
    return <FeedSkeleton />
  }
  const past = timeline.data.pages.flatMap((slice) => slice.items)
  const toCome = upcoming.data.pages.flatMap((slice) => slice.items)

  return (
    <ActivityFeedCard actions={mayCatchUpGmail && <CatchUpGmail contactId={contactId} />}>
      {toCome.length > 0 && (
        <FeedSection title={t('exchanges.upcoming')}>
          <Lines contactId={contactId} label={t('exchanges.upcoming')} exchanges={toCome} />
          <SeeMore slices={upcoming} />
        </FeedSection>
      )}
      {toDos}
      <FeedSection title={t('exchanges.past')}>
        {past.length === 0 && <p className="text-muted-foreground">{t('exchanges.none')}</p>}
        <Lines contactId={contactId} label={t('exchanges.past')} exchanges={past} />
        <SeeMore slices={timeline} />
      </FeedSection>
    </ActivityFeedCard>
  )
}

type LinesProps = { contactId: string; label: string; exchanges: Exchange[] }

/** Each exchange on the line every timeline shares, with the gestures its links offer. A click opens its panel. */
function Lines({ contactId, label, exchanges }: LinesProps) {
  const open = useOpenTheExchange()
  const organizations = useQuery(organizationsOfContactQuery(contactId)).data?.items ?? []

  return (
    <ol className="divide-y" aria-label={label}>
      {exchanges.map((exchange) => (
        <li key={exchange.id} className="-mx-2 py-1 first:pt-0 last:pb-0">
          <ExchangeLine
            exchange={exchange}
            organization={organizationKeptFor(exchange, organizations)}
            onOpen={() => open(exchange.id)}
            actions={
              <ExchangeActions exchange={exchange} onOpen={(startWith) => open(exchange.id, startWith)} />
            }
          />
        </li>
      ))}
    </ol>
  )
}

/** The contact's timeline: the upcoming exchanges, the soonest first, then the past ones, the most recent first. Scrolling loads more. */
export function ExchangesSection({
  contactId,
  contactName,
  mayCatchUpGmail = false,
  toDo,
  className,
}: Props) {
  const timeline = useInfiniteQuery(timelineQuery(contactId))
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))
  const organizations = useQuery(organizationsOfContactQuery(contactId))
  const note = useNoteExchange()
  const plan = usePlanExchange()
  const attach = useAttachFiles()

  if (!timeline.data) {
    return null
  }
  const slices = timeline.data.pages
  const mayNote = Boolean(slices[0]?._links.noteExchange)
  const mayPlan = Boolean(slices[0]?._links.planExchange)

  return (
    <TimelineCard
      className={className}
      timeline={timeline}
      upcoming={upcoming}
      upcomingItems={upcoming.data?.pages.flatMap((slice) => slice.items)}
      items={slices.flatMap((slice) => slice.items)}
      keyOf={(exchange) => exchange.id}
      renderItem={(exchange, open) => (
        <ExchangeLine
          exchange={exchange}
          organization={organizationKeptFor(exchange, organizations.data?.items ?? [])}
          onOpen={() => open()}
          actions={<ExchangeActions exchange={exchange} onOpen={open} />}
        />
      )}
      catchUp={mayCatchUpGmail && <CatchUpGmail contactId={contactId} />}
      planExchange={
        mayPlan && (
          <PlanExchangeDialog name={contactName}>
            {(close) => (
              <ContactPlanForm
                contactId={contactId}
                onCancel={close}
                onSubmit={async (body) => {
                  await plan.mutateAsync({ params: { path: { id: contactId } }, body })
                  close()
                }}
              />
            )}
          </PlanExchangeDialog>
        )
      }
      noteExchange={
        mayNote && (
          <NoteExchangeDialog name={contactName}>
            {(close, planTheFollowUp, addAToDo) => (
              <NoteThenFollowUp
                name={contactName}
                onPlanning={planTheFollowUp}
                onAddingAToDo={addAToDo}
                toDoFor={() => toDo}
                close={close}
                note={async (body, _itself, files) => {
                  const { noted } = await note.mutateAsync({ contactId, body })
                  attachTheFiles(attach, noted, files)
                }}
                plan={
                  mayPlan
                    ? (body) => plan.mutateAsync({ params: { path: { id: contactId } }, body })
                    : undefined
                }
              />
            )}
          </NoteExchangeDialog>
        )
      }
    />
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
  const plan = usePlanExchange()

  return (
    <PlanExchangeDialog name={contactName} openedByThePage={openedByThePage}>
      {(close) => (
        <ContactPlanForm
          contactId={contactId}
          onCancel={close}
          onSubmit={async (body) => {
            await plan.mutateAsync({ params: { path: { id: contactId } }, body })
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
  const plan = usePlanExchange()
  const attach = useAttachFiles()

  return (
    <NoteExchangeDialog name={contactName} openedByThePage={openedByThePage}>
      {(close, planTheFollowUp, addAToDo) => (
        <NoteThenFollowUp
          name={contactName}
          onPlanning={planTheFollowUp}
          onAddingAToDo={addAToDo}
          toDoFor={() => toDo}
          close={close}
          note={async (body, _itself, files) => {
            const { noted } = await note.mutateAsync({ contactId, body })
            attachTheFiles(attach, noted, files)
          }}
          plan={
            mayPlan ? (body) => plan.mutateAsync({ params: { path: { id: contactId } }, body }) : undefined
          }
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

  if (meetingPlace.isPending) {
    return null
  }

  return (
    <PlanForm
      proposedPlace={placeOf(meetingPlace.data?.address)}
      slot={slot}
      onSubmit={onSubmit}
      onCancel={onCancel}
    />
  )
}
