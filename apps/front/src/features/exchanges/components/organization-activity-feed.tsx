import { useInfiniteQuery } from '@tanstack/react-query'
import { ShieldAlert } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { NonWorkingDayMarker } from '@/shared/ui/event/non-working-day-marker'
import { FeedSection, ON_THE_RULE } from '@/shared/ui/feed-section'
import {
  attachTheFiles,
  useAttachFiles,
  useNoteOrganizationExchange,
  usePlanOrganizationExchange,
} from '../mutations'
import {
  exchangesToMakeConformQuery,
  type OrganizationTimeline,
  organizationTimelineQuery,
  organizationUpcomingQuery,
  useOrganizationTimelineLinks,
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
import { NoteThenFollowUp, type ToDoFor } from './follow-up'
import type { Interlocutors } from './note-form'
import { NoteForm } from './note-form'
import { useOpenTheExchange } from './opened-exchange'
import { PlanForm } from './plan-form'

type Props = {
  organizationId: string
  /** The public holidays of the account's region, to warn about an exchange planned on a day off. */
  holidayCalendar: HolidayCalendar
  /** The organization's to-dos, between what is to come and what is past. */
  toDos?: ReactNode
  /** The page is still reading what it passes in, such as its to-dos. The feed keeps its skeleton until it is done. */
  stillReading?: boolean
  className?: string
}

type Item = OrganizationTimeline['items'][number]

type ProposedProps = {
  organizationId: string
  interlocutors: Interlocutors
  /** The chosen contact, or none for the organization itself. */
  personId: string | null
  open: boolean
  onClose: () => void
}

/** The organization's past exchanges offer to log an exchange with it or with one of its contacts. */
export function useMayNoteWithTheOrganization(organizationId: string): boolean {
  const timeline = useInfiniteQuery(organizationTimelineQuery(organizationId))

  return Boolean(timeline.data?.pages[0]?._links.noteExchange)
}

/** The feed is still reading its exchanges to come or its past exchanges, and shows its skeleton meanwhile. */
export function useOrganizationFeedStillReading(organizationId: string): boolean {
  const past = useInfiniteQuery(organizationTimelineQuery(organizationId))
  const upcoming = useInfiniteQuery(organizationUpcomingQuery(organizationId))

  return past.isPending || upcoming.isPending
}

/** The exchange with the organization or one of its contacts that a gesture led to. It is logged now when the member accepts. */
export function NoteTheExchangeWithTheOrganization({
  organizationId,
  interlocutors,
  personId,
  open,
  onClose,
}: ProposedProps) {
  const note = useNoteOrganizationExchange()
  const attach = useAttachFiles()
  const timeline = useOrganizationTimelineLinks(organizationId)

  return (
    <ProposedExchangeDialog name={interlocutors.organization} open={open} onClose={onClose}>
      <NoteForm
        name={interlocutors.organization}
        interlocutors={interlocutors}
        personId={personId}
        onCancel={onClose}
        onSubmit={async (exchange, chosen, files) => {
          const { noted } = await note.mutateAsync({
            organizationId,
            link: timeline?.noteExchange,
            body: { exchange, personId: chosen },
          })
          onClose()
          attachTheFiles(attach, noted, files)
        }}
      />
    </ProposedExchangeDialog>
  )
}

/**
 * The organization's activity, told in one feed: the exchanges to come, the soonest first, then the past ones that
 * nobody handled yet, then its to-dos, then the past exchanges, the most recent first (ADR 0076). Each exchange is with
 * the organization or one of its contacts, and says who communicated. An exchange planned on a day off says so. Each
 * part loads its next slice by itself once the member reaches its end (ADR 0249).
 * The badge that counts the exchanges to redact, because their contact was forgotten, narrows the feed to them
 * (ADR 0079). Until all of it has loaded, a skeleton holds its place, so that nothing below it moves when it arrives.
 */
export function OrganizationActivityFeed({
  organizationId,
  holidayCalendar,
  toDos,
  stillReading,
  className,
}: Props) {
  const { t } = useTranslation()
  const all = useInfiniteQuery(organizationTimelineQuery(organizationId))
  const [narrowed, setNarrowed] = useState(false)
  const toMakeConform = all.data?.pages[0]?.toRedact ?? 0
  const onlyToMakeConform = narrowed && toMakeConform > 0
  const narrowedTimeline = useInfiniteQuery({
    ...exchangesToMakeConformQuery(organizationId),
    enabled: onlyToMakeConform,
  })
  const timeline = onlyToMakeConform && narrowedTimeline.data ? narrowedTimeline : all
  const upcoming = useInfiniteQuery(organizationUpcomingQuery(organizationId))

  if (stillReading || !timeline.data || !upcoming.data) {
    return <FeedSkeleton className={className} />
  }
  const { toHandle, handled: past } = toHandleApart(
    timeline.data.pages.flatMap((slice) => slice.items),
    (item) => item.exchange,
  )
  const toCome = onlyToMakeConform ? [] : upcoming.data.pages.flatMap((slice) => slice.items)

  return (
    <ActivityFeedCard
      className={className}
      actions={
        <>
          {toMakeConform > 0 && (
            <ToMakeConformBadge count={toMakeConform} pressed={onlyToMakeConform} onPress={setNarrowed} />
          )}
          {all.data?.pages[0]?._links.reimportGmail && (
            <CatchUpGmail
              organizationId={organizationId}
              reimportGmail={all.data.pages[0]._links.reimportGmail}
            />
          )}
        </>
      }
    >
      {toCome.length > 0 && (
        <FeedSection title={t('exchanges.upcoming')}>
          <ContinuedPart slices={upcoming} loaded={toCome.length}>
            <Lines
              label={t('exchanges.upcoming')}
              items={toCome}
              notice={(item) => (
                <NonWorkingDayMarker moment={item.exchange.occurredAt} calendar={holidayCalendar} />
              )}
            />
          </ContinuedPart>
        </FeedSection>
      )}
      {toHandle.length > 0 && (
        <FeedSection title={t('exchanges.toHandle')}>
          <Lines label={t('exchanges.toHandle')} items={toHandle} />
        </FeedSection>
      )}
      {!onlyToMakeConform && toDos}
      <FeedSection title={t('exchanges.past')}>
        {past.length === 0 && (
          <p className={cn('text-muted-foreground', ON_THE_RULE)}>{t('exchanges.none')}</p>
        )}
        <ContinuedPart slices={timeline} loaded={past.length}>
          <Lines label={t('exchanges.past')} items={past} />
        </ContinuedPart>
      </FeedSection>
    </ActivityFeedCard>
  )
}

type LinesProps = {
  label: string
  items: Item[]
  /** What the line warns about, beside its markers. */
  notice?: (item: Item) => ReactNode
}

/** Each exchange on the line every timeline shares, with the gestures its links offer. A click opens its panel. */
function Lines({ label, items, notice }: LinesProps) {
  const open = useOpenTheExchange()

  return (
    <ol aria-label={label}>
      {items.map((item) => (
        <li key={item.exchange.id}>
          <ExchangeLine
            exchange={item.exchange}
            interlocutor={item.interlocutor}
            notice={notice?.(item)}
            onOpen={() => open(item.exchange.id)}
            gesturesOnHover
            onTheTimeline
            actions={
              <ExchangeActions
                exchange={item.exchange}
                onOpen={(startWith) => open(item.exchange.id, startWith)}
              />
            }
          />
        </li>
      ))}
    </ol>
  )
}

type GestureProps = {
  organizationId: string
  interlocutors: Interlocutors
  /** The page opens the dialog from its gesture in the card's header. */
  openedByThePage: OpenedByThePage
}

type PlanProps = GestureProps & {
  /** The organization's address on one line, where the form proposes to hold a meeting. */
  meetingPlace?: string
}

/** Plans an exchange with the organization or one of its contacts. */
export function PlanAnExchangeWithTheOrganization({
  organizationId,
  interlocutors,
  meetingPlace,
  openedByThePage,
}: PlanProps) {
  const plan = usePlanOrganizationExchange(organizationId)
  const timeline = useOrganizationTimelineLinks(organizationId)
  const prospectPlaces = useProspectPlaces({ kind: 'organization', id: organizationId })

  return (
    <PlanExchangeDialog name={interlocutors.organization} openedByThePage={openedByThePage}>
      {(close) => (
        <PlanForm
          interlocutors={interlocutors}
          proposedPlace={meetingPlace}
          prospectPlaces={prospectPlaces}
          onCancel={close}
          onSubmit={async (exchange, personId) => {
            await plan.mutateAsync({ link: timeline?.planExchange, body: { exchange, personId } })
            close()
          }}
        />
      )}
    </PlanExchangeDialog>
  )
}

type NoteProps = GestureProps & {
  mayPlan: boolean
  /** The form of a to-do for whoever an exchange was just logged with, which « Et ensuite ? » offers. */
  toDoFor?: ToDoFor
}

/** Logs an exchange with the organization or one of its contacts, then asks what comes next. */
export function NoteAnExchangeWithTheOrganization({
  organizationId,
  interlocutors,
  mayPlan,
  toDoFor,
  openedByThePage,
}: NoteProps) {
  const note = useNoteOrganizationExchange()
  const plan = usePlanOrganizationExchange(organizationId)
  const attach = useAttachFiles()
  const timeline = useOrganizationTimelineLinks(organizationId)
  const prospectPlaces = useProspectPlaces({ kind: 'organization', id: organizationId })

  return (
    <NoteExchangeDialog name={interlocutors.organization} openedByThePage={openedByThePage}>
      {(close, planTheFollowUp, addAToDo) => (
        <NoteThenFollowUp
          name={interlocutors.organization}
          onPlanning={planTheFollowUp}
          onAddingAToDo={addAToDo}
          toDoFor={toDoFor}
          interlocutors={interlocutors}
          close={close}
          prospectPlaces={prospectPlaces}
          note={async (exchange, personId, files) => {
            const { noted } = await note.mutateAsync({
              organizationId,
              link: timeline?.noteExchange,
              body: { exchange, personId },
            })
            attachTheFiles(attach, noted, files)
          }}
          plan={
            mayPlan
              ? (exchange, personId) =>
                  plan.mutateAsync({ link: timeline?.planExchange, body: { exchange, personId } })
              : undefined
          }
        />
      )}
    </NoteExchangeDialog>
  )
}

type BadgeProps = { count: number; pressed: boolean; onPress: (pressed: boolean) => void }

/** How many exchanges are to redact. When it is pressed, the feed shows only them. */
function ToMakeConformBadge({ count, pressed, onPress }: BadgeProps) {
  const { t } = useTranslation()

  return (
    <Button
      size="sm"
      variant={pressed ? 'secondary' : 'outline'}
      aria-pressed={pressed}
      title={t('exchanges.onlyToMakeConform')}
      onClick={() => onPress(!pressed)}
    >
      <ShieldAlert aria-hidden className="text-warning" />
      {t('exchanges.toMakeConformCount', { count })}
    </Button>
  )
}
