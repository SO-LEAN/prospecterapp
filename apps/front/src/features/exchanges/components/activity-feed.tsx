import type { UseInfiniteQueryResult } from '@tanstack/react-query'
import { type ReactNode, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { ContinuousList, type Slices } from '@/shared/ui/continuous-list'
import { ON_THE_RULE, Timeline } from '@/shared/ui/feed-section'
import { Skeleton } from '@/shared/ui/skeleton'

type Props = {
  /** The gestures in its header, beside its title. */
  actions?: ReactNode
  className?: string
  children: ReactNode
}

/**
 * The card that tells a relation's activity: what is to come, what is to do, then what is past, as its title's legend
 * says, ahead of its header's gestures. Until all of it has loaded, `FeedSkeleton` holds its place, so that nothing
 * below it moves when it arrives.
 */
export function ActivityFeedCard({ actions, className, children }: Props) {
  const { t } = useTranslation()
  const titleId = useId()

  return (
    <Card role="region" aria-labelledby={titleId} className={className}>
      <CardHeader>
        <CardTitle id={titleId}>{t('exchanges.feed.title')}</CardTitle>
        <CardAction className="flex flex-wrap items-center justify-end gap-2">
          <span className="text-muted-foreground text-sm">{t('exchanges.feed.legend')}</span>
          {actions}
        </CardAction>
      </CardHeader>
      <CardContent className="text-sm">
        <Timeline>{children}</Timeline>
      </CardContent>
    </Card>
  )
}

/**
 * Holds the feed's place while its content loads, in the timeline's shape, so that the card below it does not move when
 * the feed arrives.
 */
export function FeedSkeleton({ className }: { className?: string }) {
  const { t } = useTranslation()
  const titleId = useId()

  return (
    <Card role="region" aria-labelledby={titleId} aria-busy="true" className={className}>
      <CardHeader>
        <CardTitle id={titleId}>{t('exchanges.feed.title')}</CardTitle>
      </CardHeader>
      <CardContent>
        <Timeline>
          <PartSkeleton>
            <LineSkeleton />
          </PartSkeleton>
          <PartSkeleton>
            <LineSkeleton />
            <LineSkeleton />
          </PartSkeleton>
        </Timeline>
      </CardContent>
    </Card>
  )
}

/** A part of the feed while it loads: its title on the rule, then its lines. */
function PartSkeleton({ children }: { children: ReactNode }) {
  return (
    <div>
      <div className={cn('flex min-h-8 items-center', ON_THE_RULE)}>
        <Skeleton className="h-3 w-20" />
      </div>
      {children}
    </div>
  )
}

/** A line while it loads: its tile over the rule, its day and its title. */
function LineSkeleton() {
  return (
    <div className="flex items-start gap-3 px-2 py-2">
      <Skeleton className="relative size-6.5 shrink-0 rounded-md" />
      <Skeleton className="h-9 w-24 shrink-0" />
      <Skeleton className="h-5 flex-1" />
    </div>
  )
}

/** A part's rows: the items of its own ordered list, never those of a list nested in a line. */
const PART_ROWS = ':scope > ol > li'

/** Its status starts on the rule, right below the part's last line. */
const STATUS_ON_THE_RULE = cn(ON_THE_RULE, 'justify-start py-0')

type ContinuedPartProps = { slices: Slices; loaded: number; children: ReactNode }

/**
 * A part of the feed that loads its next slice by itself once the member reaches its end, as the lists do (ADR 0249).
 * Other parts follow it, so it does not say « Fin de la liste ».
 */
export function ContinuedPart({ slices, loaded, children }: ContinuedPartProps) {
  return (
    <ContinuousList
      slices={slices}
      loaded={loaded}
      rows={PART_ROWS}
      saysItsEnd={false}
      className={STATUS_ON_THE_RULE}
    >
      {children}
    </ContinuousList>
  )
}

/** « Voir plus » loads the next slice, only when the member asks for it. */
export function SeeMore({ slices }: { slices: UseInfiniteQueryResult }) {
  const { t } = useTranslation()

  if (!slices.hasNextPage) return null
  return (
    <div className={cn('pt-2', ON_THE_RULE)}>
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
