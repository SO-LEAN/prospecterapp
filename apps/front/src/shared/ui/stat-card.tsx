import { Link, type LinkOptions } from '@tanstack/react-router'
import { ChevronRight } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { formatNumber } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Card, CardContent } from '@/shared/ui/card'

/** The label, the figure and the detail, each on its row of the grid around the card. */
const ON_THE_ROWS_OF_ITS_GRID = cn('row-span-3 grid grid-rows-subgrid')
const COMPACT_CARD = cn(ON_THE_ROWS_OF_ITS_GRID, 'gap-1 py-3')

/** Where a figure leads, and that place's name in the figure's accessible label. */
export type Destination = { link: LinkOptions; name: string }

type Props = {
  label: string
  value: number
  /** The line that details the figure. It sits under the figure and wraps onto as many lines as it needs. */
  detail: string
  destination?: Destination
}

/**
 * Shows a figure compactly: its label sits above it, and the line that details it sits under it. A figure that has a
 * destination is a link to what it counts, and looks like one: a hover, a focus ring and a chevron. A figure without one
 * shows none of them.
 *
 * In a grid, the card spans three of the grid's rows and lays its label, figure and detail on them (a subgrid). A label
 * that wraps onto two lines moves its whole row's figures down together, so they stay aligned.
 */
export function StatCard({ label, value, detail, destination }: Props) {
  const { t } = useTranslation()
  const figure = formatNumber(value)

  if (!destination) {
    return (
      <Card className={COMPACT_CARD}>
        <Figure label={label} figure={figure} detail={detail} />
      </Card>
    )
  }

  return (
    <Link
      {...destination.link}
      aria-label={t('dashboard.figures.leadsTo', {
        figure,
        label,
        destination: destination.name,
      })}
      className={cn(
        ON_THE_ROWS_OF_ITS_GRID,
        'group rounded-card ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2',
      )}
    >
      <Card className={cn(COMPACT_CARD, 'transition group-hover:border-primary/40 group-hover:shadow-md')}>
        <Figure label={label} figure={figure} detail={detail}>
          <ChevronRight
            className="col-start-2 row-span-3 row-start-1 size-4 self-center text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-foreground"
            aria-hidden
          />
        </Figure>
      </Card>
    </Link>
  )
}

type FigureProps = { label: string; figure: string; detail: string; children?: ReactNode }

function Figure({ label, figure, detail, children }: FigureProps) {
  return (
    <CardContent
      className={cn(
        ON_THE_ROWS_OF_ITS_GRID,
        'grid-flow-col grid-cols-[minmax(0,1fr)_auto] gap-x-2 gap-y-1 px-4',
      )}
    >
      <p className="font-medium text-muted-foreground text-xs uppercase">{label}</p>
      <p className="font-semibold text-2xl tabular-nums tracking-tight">{figure}</p>
      <p className="text-muted-foreground text-xs">{detail}</p>
      {children}
    </CardContent>
  )
}
