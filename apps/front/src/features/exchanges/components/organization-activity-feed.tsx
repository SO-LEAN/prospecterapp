import { useInfiniteQuery } from '@tanstack/react-query'
import { ShieldAlert } from 'lucide-react'
import { type ReactNode, useState } from 'react'
import { useTranslation } from 'react-i18next'
import type { SalesCalendar } from '@/shared/lib/sales-calendar'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { NonWorkingDayMarker } from '@/shared/ui/event/non-working-day-marker'
import { FeedSection, ON_THE_RULE } from '@/shared/ui/feed-section'
import {
  attachTheFiles,
  useAttachFiles,
  useLogOrganizationExchange,
  usePlanOrganizationExchange,
} from '../mutations'
import {
  exchangesToRedactQuery,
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
  LogExchangeDialog,
  type OpenedByThePage,
  PlanExchangeDialog,
  ProposedExchangeDialog,
} from './exchange-dialogs'
import { ExchangeLine } from './exchange-line'
import { NoteThenFollowUp, type ToDoFor } from './follow-up'
import type { Interlocutors } from './log-form'
import { LogForm } from './log-form'
import { useOpenTheExchange } from './opened-exchange'
import { PlanForm } from './plan-form'

type Props = {
  organizationId: string
  salesCalendar: SalesCalendar
  toDos?: ReactNode
  stillReading?: boolean
  className?: string
}

type Item = OrganizationTimeline['items'][number]

type ProposedProps = {
  organizationId: string
  interlocutors: Interlocutors
  personId: string | null
  open: boolean
  onClose: () => void
}

export function useMayNoteWithTheOrganization(organizationId: string): boolean {
  const timeline = useInfiniteQuery(organizationTimelineQuery(organizationId))

  return Boolean(timeline.data?.pages[0]?._links.noteExchange)
}

export function useOrganizationFeedStillReading(organizationId: string): boolean {
  const past = useInfiniteQuery(organizationTimelineQuery(organizationId))
  const upcoming = useInfiniteQuery(organizationUpcomingQuery(organizationId))

  return past.isPending || upcoming.isPending
}

export function LogTheExchangeWithTheOrganization({
  organizationId,
  interlocutors,
  personId,
  open,
  onClose,
}: ProposedProps) {
  const note = useLogOrganizationExchange()
  const attach = useAttachFiles()
  const timeline = useOrganizationTimelineLinks(organizationId)

  return (
    <ProposedExchangeDialog name={interlocutors.organization} open={open} onClose={onClose}>
      <LogForm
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
 * The parts' order follows ADR 0076. Each part loads its next slice by itself once the member reaches its end
 * (ADR 0249).
 */
export function OrganizationActivityFeed({
  organizationId,
  salesCalendar,
  toDos,
  stillReading,
  className,
}: Props) {
  const { t } = useTranslation()
  const all = useInfiniteQuery(organizationTimelineQuery(organizationId))
  const [narrowed, setNarrowed] = useState(false)
  const toRedact = all.data?.pages[0]?.toRedact ?? 0
  const onlyToRedact = narrowed && toRedact > 0
  const narrowedTimeline = useInfiniteQuery({
    ...exchangesToRedactQuery(organizationId),
    enabled: onlyToRedact,
  })
  const timeline = onlyToRedact && narrowedTimeline.data ? narrowedTimeline : all
  const upcoming = useInfiniteQuery(organizationUpcomingQuery(organizationId))

  if (stillReading || !timeline.data || !upcoming.data) {
    return <FeedSkeleton className={className} />
  }
  const { toHandle, handled: past } = toHandleApart(
    timeline.data.pages.flatMap((slice) => slice.items),
    (item) => item.exchange,
  )
  const toCome = onlyToRedact ? [] : upcoming.data.pages.flatMap((slice) => slice.items)

  return (
    <ActivityFeedCard
      className={className}
      actions={
        <>
          {toRedact > 0 && <ToRedactBadge count={toRedact} pressed={onlyToRedact} onPress={setNarrowed} />}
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
                <NonWorkingDayMarker moment={item.exchange.occurredAt} calendar={salesCalendar} />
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
      {!onlyToRedact && toDos}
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
  notice?: (item: Item) => ReactNode
}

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
  openedByThePage: OpenedByThePage
}

type PlanProps = GestureProps & {
  meetingPlace?: string
}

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
  toDoFor?: ToDoFor
}

export function LogAnExchangeWithTheOrganization({
  organizationId,
  interlocutors,
  mayPlan,
  toDoFor,
  openedByThePage,
}: NoteProps) {
  const note = useLogOrganizationExchange()
  const plan = usePlanOrganizationExchange(organizationId)
  const attach = useAttachFiles()
  const timeline = useOrganizationTimelineLinks(organizationId)
  const prospectPlaces = useProspectPlaces({ kind: 'organization', id: organizationId })

  return (
    <LogExchangeDialog name={interlocutors.organization} openedByThePage={openedByThePage}>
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
    </LogExchangeDialog>
  )
}

type BadgeProps = { count: number; pressed: boolean; onPress: (pressed: boolean) => void }

/** An exchange is to redact once its contact was forgotten (ADR 0079). */
function ToRedactBadge({ count, pressed, onPress }: BadgeProps) {
  const { t } = useTranslation()

  return (
    <Button
      size="sm"
      variant={pressed ? 'secondary' : 'outline'}
      aria-pressed={pressed}
      title={t('exchanges.onlyToRedact')}
      onClick={() => onPress(!pressed)}
    >
      <ShieldAlert aria-hidden className="text-warning" />
      {t('exchanges.toRedactCount', { count })}
    </Button>
  )
}
