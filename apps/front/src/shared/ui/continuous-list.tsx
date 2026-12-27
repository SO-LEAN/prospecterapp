import { Loader2 } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { type Slices, useNextSlices } from '@/shared/hooks/use-next-slices'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'

export type { Slices }

type Props = {
  slices: Slices
  loaded: number
  /** The rows are a table's by default. */
  rows?: string
  /** False for one part of a longer whole. */
  saysItsEnd?: boolean
  /** Reads one slice after another while it seeks a row it does not hold yet. */
  seeks?: boolean
  className?: string
  children: ReactNode
}

/** ADR 0246, 0249. */
export function ContinuousList({
  slices,
  loaded,
  rows,
  saysItsEnd = true,
  seeks = false,
  className,
  children,
}: Props) {
  const { list, end, loadNext } = useNextSlices(slices, loaded, { rows, seeks })

  return (
    <div ref={list}>
      {children}
      <div ref={end} />
      <Status slices={slices} saysItsEnd={saysItsEnd} className={className} />
      {slices.hasNextPage && (
        <LoadMore
          loading={slices.isFetchingNextPage}
          failed={slices.isFetchNextPageError}
          onLoad={loadNext}
          className={className}
        />
      )}
    </div>
  )
}

type LoadMoreProps = { loading: boolean; failed: boolean; onLoad: () => void; className?: string }

/**
 * Hidden from sight until it takes the focus. It shows once a slice failed, since the list then stops reading by
 * itself. It waits while a slice loads, since a second press would restart the read.
 */
function LoadMore({ loading, failed, onLoad, className }: LoadMoreProps) {
  const { t } = useTranslation()

  return (
    <div className={cn('flex justify-center', className)}>
      <Button
        variant="outline"
        className={cn(!failed && 'sr-only focus-visible:not-sr-only')}
        onClick={onLoad}
        disabled={loading}
      >
        {t('common.loadMore')}
      </Button>
    </div>
  )
}

type StatusProps = { slices: Slices; saysItsEnd: boolean; className?: string }

function Status({ slices, saysItsEnd, className }: StatusProps) {
  const { t } = useTranslation()

  return (
    <p
      role="status"
      className={cn('flex items-center justify-center gap-2 py-3 text-muted-foreground text-sm', className)}
    >
      {slices.isFetchingNextPage && (
        <>
          <Loader2 aria-hidden className="size-4 animate-spin" /> {t('common.loading')}
        </>
      )}
      {saysItsEnd && !slices.hasNextPage && t('common.endOfList')}
    </p>
  )
}
