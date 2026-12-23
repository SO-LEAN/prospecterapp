import { type ReactNode, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { ContinuousList, type Slices } from '@/shared/ui/continuous-list'
import { ON_THE_RULE, Timeline } from '@/shared/ui/feed-section'
import { Skeleton } from '@/shared/ui/skeleton'

type Props = {
  actions?: ReactNode
  className?: string
  children: ReactNode
}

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

function LineSkeleton() {
  return (
    <div className="flex items-start gap-3 px-2 py-2">
      <Skeleton className="relative size-6.5 shrink-0 rounded-md" />
      <Skeleton className="h-9 w-24 shrink-0" />
      <Skeleton className="h-5 flex-1" />
    </div>
  )
}

/** Never the rows of a list nested in a line. */
const PART_ROWS = ':scope > ol > li'

const STATUS_ON_THE_RULE = cn(ON_THE_RULE, 'justify-start py-0')

type ContinuedPartProps = { slices: Slices; loaded: number; children: ReactNode }

/** Other parts follow it, so it does not say « Fin de la liste » (ADR 0249). */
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
