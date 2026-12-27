import { useInfiniteQuery, useQuery } from '@tanstack/react-query'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { type OrganizationOfContact, organizationsOfContactQuery } from '@/features/contacts/queries'
import type { Link } from '@/shared/api/commands'
import { placeOf } from '@/shared/lib/address'
import type { SalesCalendar } from '@/shared/lib/sales-calendar'
import { cn } from '@/shared/lib/utils'
import { NonWorkingDayMarker } from '@/shared/ui/event/non-working-day-marker'
import { FeedSection, ON_THE_RULE } from '@/shared/ui/feed-section'
import { attachTheFiles, useAttachFiles, useLogExchange, usePlanExchange } from '../mutations'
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
  LogExchangeDialog,
  type OpenedByThePage,
  PlanExchangeDialog,
  ProposedExchangeDialog,
} from './exchange-dialogs'
import { ExchangeLine } from './exchange-line'
import { NoteThenFollowUp, type ToDoForm } from './follow-up'
import { LogForm } from './log-form'
import { useOpenTheExchange } from './opened-exchange'
import { PlanForm } from './plan-form'

const organizationKeptFor = (exchange: Exchange, organizations: OrganizationOfContact[]) =>
  organizations.find((organization) => exchange.organizationIds.includes(organization.id))?.name

export function useMayNoteWithTheContact(contactId: string): boolean {
  const timeline = useInfiniteQuery(timelineQuery(contactId))

  return Boolean(timeline.data?.pages[0]?._links.noteExchange)
}

type ProposedProps = { contactId: string; contactName: string; open: boolean; onClose: () => void }

export function LogTheExchangeWithTheContact({ contactId, contactName, open, onClose }: ProposedProps) {
  const note = useLogExchange()
  const timeline = useContactTimelineLinks(contactId)
  const attach = useAttachFiles()

  return (
    <ProposedExchangeDialog name={contactName} open={open} onClose={onClose}>
      <LogForm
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
  reimportGmail?: Link
  salesCalendar: SalesCalendar
  toDos?: ReactNode
  stillReading?: boolean
}

export function useContactFeedStillReading(contactId: string): boolean {
  const past = useInfiniteQuery(timelineQuery(contactId))
  const upcoming = useInfiniteQuery(upcomingQuery(contactId))

  return past.isPending || upcoming.isPending
}

/** Each part loads its next slice by itself once the member reaches its end (ADR 0249). */
export function ContactActivityFeed({
  contactId,
  reimportGmail,
  salesCalendar,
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
                <NonWorkingDayMarker moment={exchange.occurredAt} calendar={salesCalendar} />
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
  notice?: (exchange: Exchange) => ReactNode
}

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
  openedByThePage: OpenedByThePage
}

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
  toDo?: ToDoForm
}

export function LogAnExchangeWithTheContact({
  contactId,
  contactName,
  mayPlan,
  toDo,
  openedByThePage,
}: NoteProps) {
  const note = useLogExchange()
  const plan = usePlanExchange(contactId)
  const attach = useAttachFiles()
  const timeline = useContactTimelineLinks(contactId)
  const prospectPlaces = useProspectPlaces({ kind: 'person', id: contactId })

  return (
    <LogExchangeDialog name={contactName} openedByThePage={openedByThePage}>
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
    </LogExchangeDialog>
  )
}

type ContactPlanFormProps = {
  contactId: string
  onSubmit: (exchange: PlannedExchangeInput) => Promise<unknown>
  onCancel: () => void
  slot?: Slot
}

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
