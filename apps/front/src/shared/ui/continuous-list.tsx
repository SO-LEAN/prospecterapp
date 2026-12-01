import { Loader2 } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { type Slices, useNextSlices } from '@/shared/hooks/use-next-slices'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'

export type { Slices }

type Props = { slices: Slices; loaded: number; children: ReactNode }

/** A list that continues by itself once the member reaches its end (ADR 0246). */
export function ContinuousList({ slices, loaded, children }: Props) {
  const { list, end, loadNext } = useNextSlices(slices, loaded)

  return (
    <div ref={list}>
      {children}
      <div ref={end} />
      <Status slices={slices} />
      {slices.hasNextPage && (
        <LoadMore
          loading={slices.isFetchingNextPage}
          failed={slices.isFetchNextPageError}
          onLoad={loadNext}
        />
      )}
    </div>
  )
}

/**
 * « Charger plus », for a screen reader, hidden from sight until it takes the focus. It shows once a slice failed, since
 * the list then stops reading by itself. It waits while a slice loads, since a second press would restart the read.
 */
function LoadMore({ loading, failed, onLoad }: { loading: boolean; failed: boolean; onLoad: () => void }) {
  const { t } = useTranslation()

  return (
    <div className="flex justify-center">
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

/** Says, politely, that the next slice loads, or that nothing follows once everything is loaded. */
function Status({ slices }: { slices: Slices }) {
  const { t } = useTranslation()

  return (
    <p role="status" className="flex items-center justify-center gap-2 py-3 text-muted-foreground text-sm">
      {slices.isFetchingNextPage && (
        <>
          <Loader2 aria-hidden className="size-4 animate-spin" /> {t('common.loading')}
        </>
      )}
      {!slices.hasNextPage && t('common.endOfList')}
    </p>
  )
}
