import { type UseInfiniteQueryResult, useInfiniteQuery } from '@tanstack/react-query'
import { ShieldAlert } from 'lucide-react'
import { type ReactNode, useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { NonWorkingDayMarker } from '@/shared/ui/event/non-working-day-marker'
import { FeedSection } from '@/shared/ui/feed-section'
import { Skeleton } from '@/shared/ui/skeleton'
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
} from '../queries'
import { CatchUpGmail } from './catch-up-gmail'
import { ExchangeActions } from './exchange-actions'
import { ExchangeLine } from './exchange-line'
import { NoteThenFollowUp, type ToDoFor } from './follow-up'
import type { Interlocutors } from './note-form'
import { NoteForm } from './note-form'
import { useOpenTheExchange } from './opened-exchange'
import { PlanForm } from './plan-form'
import { NoteExchangeDialog, PlanExchangeDialog, ProposedExchangeDialog } from './timeline-card'

type Props = {
  organizationId: string
  interlocutors: Interlocutors
  /** The organization's address on one line, where the form proposes to hold a meeting. */
  meetingPlace?: string
  /** The public holidays of the account's region, to warn about an exchange planned on a day off. */
  holidayCalendar: HolidayCalendar
  /** The organization's to-dos, between what is to come and what is past. */
  toDos?: ReactNode
  /** The form of a to-do for whoever an exchange was just logged with, which « Et ensuite ? » offers. */
  toDoFor?: ToDoFor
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

  return (
    <ProposedExchangeDialog name={interlocutors.organization} open={open} onClose={onClose}>
      <NoteForm
        name={interlocutors.organization}
        interlocutors={interlocutors}
        personId={personId}
        onCancel={onClose}
        onSubmit={async (exchange, chosen, files) => {
          const { noted } = await note.mutateAsync({ organizationId, body: { exchange, personId: chosen } })
          onClose()
          attachTheFiles(attach, noted, files)
        }}
      />
    </ProposedExchangeDialog>
  )
}

/**
 * The organization's activity, told in one feed: the exchanges to come, the soonest first, then its to-dos, then the
 * past exchanges, the most recent first (ADR 0076). Each exchange is with the organization or one of its contacts,
 * and says who communicated. An exchange planned on a day off says so. The past loads on demand, by « Voir plus ».
 * The badge that counts the exchanges to redact, because their contact was forgotten, narrows the feed to them
 * (ADR 0079). Until all of it has loaded, a skeleton holds its place, so that nothing below it moves when it arrives.
 */
export function OrganizationActivityFeed({
  organizationId,
  interlocutors,
  meetingPlace,
  holidayCalendar,
  toDos,
  toDoFor,
  stillReading,
  className,
}: Props) {
  const { t } = useTranslation()
  const titleId = useId()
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
  const first = timeline.data.pages[0]
  const past = timeline.data.pages.flatMap((slice) => slice.items)
  const toCome = onlyToMakeConform ? [] : upcoming.data.pages.flatMap((slice) => slice.items)

  return (
    <Card role="region" aria-labelledby={titleId} className={className}>
      <CardHeader>
        <CardTitle id={titleId}>{t('exchanges.feed.title')}</CardTitle>
        <CardAction className="flex flex-wrap justify-end gap-2">
          {toMakeConform > 0 && (
            <ToMakeConformBadge count={toMakeConform} pressed={onlyToMakeConform} onPress={setNarrowed} />
          )}
          {all.data?.pages[0]?._links.reimportGmail && <CatchUpGmail organizationId={organizationId} />}
          {first?._links.planExchange && (
            <PlanTheExchange
              organizationId={organizationId}
              interlocutors={interlocutors}
              meetingPlace={meetingPlace}
            />
          )}
          {first?._links.noteExchange && (
            <NoteAnExchange
              organizationId={organizationId}
              interlocutors={interlocutors}
              mayPlan={Boolean(first._links.planExchange)}
              toDoFor={toDoFor}
            />
          )}
        </CardAction>
      </CardHeader>
      <CardContent className="space-y-6 text-sm">
        {toCome.length > 0 && (
          <FeedSection title={t('exchanges.upcoming')}>
            <Lines
              label={t('exchanges.upcoming')}
              items={toCome}
              notice={(item) => (
                <NonWorkingDayMarker moment={item.exchange.occurredAt} calendar={holidayCalendar} />
              )}
            />
            <SeeMore slices={upcoming} />
          </FeedSection>
        )}
        {!onlyToMakeConform && toDos}
        <FeedSection title={t('exchanges.past')}>
          {past.length === 0 && <p className="text-muted-foreground">{t('exchanges.none')}</p>}
          <Lines label={t('exchanges.past')} items={past} />
          <SeeMore slices={timeline} />
        </FeedSection>
      </CardContent>
    </Card>
  )
}

/** Holds the feed's place while its content loads, so that the card below it does not move when the feed arrives. */
function FeedSkeleton({ className }: { className?: string }) {
  const { t } = useTranslation()
  const titleId = useId()

  return (
    <Card role="region" aria-labelledby={titleId} aria-busy="true" className={className}>
      <CardHeader>
        <CardTitle id={titleId}>{t('exchanges.feed.title')}</CardTitle>
        <CardAction>
          <Skeleton className="h-9 w-64" />
        </CardAction>
      </CardHeader>
      <CardContent className="space-y-6">
        <PartSkeleton>
          <Skeleton className="h-5 w-48" />
        </PartSkeleton>
        <PartSkeleton>
          <Skeleton className="h-14 w-full" />
          <Skeleton className="h-14 w-full" />
        </PartSkeleton>
      </CardContent>
    </Card>
  )
}

/** A part of the feed while it loads: its title, then its lines. */
function PartSkeleton({ children }: { children: ReactNode }) {
  return (
    <div className="space-y-1">
      <div className="flex min-h-8 items-center">
        <Skeleton className="h-3 w-20" />
      </div>
      {children}
    </div>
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
    <ol className="divide-y" aria-label={label}>
      {items.map((item) => (
        <li key={item.exchange.id} className="-mx-2 py-1 first:pt-0 last:pb-0">
          <ExchangeLine
            exchange={item.exchange}
            interlocutor={item.interlocutor}
            notice={notice?.(item)}
            onOpen={() => open(item.exchange.id)}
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

/** « Voir plus » loads the next slice, only when the member asks for it. */
function SeeMore({ slices }: { slices: UseInfiniteQueryResult }) {
  const { t } = useTranslation()

  if (!slices.hasNextPage) return null
  return (
    <div className="flex justify-center pt-2">
      <Button
        variant="outline"
        size="sm"
        onClick={() => void slices.fetchNextPage()}
        disabled={slices.isFetchingNextPage}
      >
        {t('exchanges.feed.seeMore')}
      </Button>
    </div>
  )
}

type GestureProps = { organizationId: string; interlocutors: Interlocutors }

/** Plans an exchange with the organization or one of its contacts. */
function PlanTheExchange({
  organizationId,
  interlocutors,
  meetingPlace,
}: GestureProps & { meetingPlace?: string }) {
  const plan = usePlanOrganizationExchange()

  return (
    <PlanExchangeDialog name={interlocutors.organization}>
      {(close) => (
        <PlanForm
          interlocutors={interlocutors}
          proposedPlace={meetingPlace}
          onCancel={close}
          onSubmit={async (exchange, personId) => {
            await plan.mutateAsync({ params: { path: { id: organizationId } }, body: { exchange, personId } })
            close()
          }}
        />
      )}
    </PlanExchangeDialog>
  )
}

type NoteProps = GestureProps & { mayPlan: boolean; toDoFor?: ToDoFor }

/** Logs an exchange with the organization or one of its contacts, then asks what comes next. */
function NoteAnExchange({ organizationId, interlocutors, mayPlan, toDoFor }: NoteProps) {
  const note = useNoteOrganizationExchange()
  const plan = usePlanOrganizationExchange()
  const attach = useAttachFiles()

  return (
    <NoteExchangeDialog name={interlocutors.organization}>
      {(close, planTheFollowUp, addAToDo) => (
        <NoteThenFollowUp
          name={interlocutors.organization}
          onPlanning={planTheFollowUp}
          onAddingAToDo={addAToDo}
          toDoFor={toDoFor}
          interlocutors={interlocutors}
          close={close}
          note={async (exchange, personId, files) => {
            const { noted } = await note.mutateAsync({ organizationId, body: { exchange, personId } })
            attachTheFiles(attach, noted, files)
          }}
          plan={
            mayPlan
              ? (exchange, personId) =>
                  plan.mutateAsync({ params: { path: { id: organizationId } }, body: { exchange, personId } })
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
