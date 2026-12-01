import type { UseInfiniteQueryResult } from '@tanstack/react-query'
import { type ReactNode, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { Skeleton } from '@/shared/ui/skeleton'

type Props = {
  /** The gestures in its header, beside its title. */
  actions?: ReactNode
  className?: string
  children: ReactNode
}

/**
 * The card that tells a relation's activity: what is to come, what is to do, then what is past, as its title's legend
 * says, ahead of the gestures of its header. Until all of it has
 * loaded, `FeedSkeleton` holds its place, so that nothing below it moves when it arrives.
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
      <CardContent className="space-y-6 text-sm">{children}</CardContent>
    </Card>
  )
}

/** Holds the feed's place while its content loads, so that the card below it does not move when the feed arrives. */
export function FeedSkeleton({ className }: { className?: string }) {
  const { t } = useTranslation()
  const titleId = useId()

  return (
    <Card role="region" aria-labelledby={titleId} aria-busy="true" className={className}>
      <CardHeader>
        <CardTitle id={titleId}>{t('exchanges.feed.title')}</CardTitle>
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

/** « Voir plus » loads the next slice, only when the member asks for it. */
export function SeeMore({ slices }: { slices: UseInfiniteQueryResult }) {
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
