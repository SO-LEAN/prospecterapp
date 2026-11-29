import { Link, type LinkOptions } from '@tanstack/react-router'
import { ChevronRight } from 'lucide-react'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { formatNumber } from '@/shared/lib/format'
import { Card, CardContent } from '@/shared/ui/card'

/** Where a figure leads, and that place's name in the figure's accessible label. */
export type Destination = { link: LinkOptions; name: string }

type Props = {
  label: string
  value: number
  /** The figure counts only the first ones: more may follow. */
  more?: boolean
  /** The line beside the figure that details it. */
  detail: string
  destination?: Destination
}

/**
 * A compact figure: its label above it, then the figure with the line that details it. A figure that has a destination
 * is a link to what it counts, and looks like one: a hover, a focus ring and a chevron. A figure without one shows none
 * of them.
 */
export function StatCard({ label, value, more = false, detail, destination }: Props) {
  const { t } = useTranslation()
  const figure = more ? t('dashboard.stats.more', { figure: formatNumber(value) }) : formatNumber(value)

  if (!destination) {
    return (
      <Card className="h-full py-3">
        <Figure label={label} figure={figure} detail={detail} />
      </Card>
    )
  }

  return (
    <Link
      {...destination.link}
      aria-label={t('dashboard.stats.leadsTo', {
        figure,
        label,
        destination: destination.name,
      })}
      className="group block h-full rounded-card ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
    >
      <Card className="h-full py-3 transition group-hover:border-primary/40 group-hover:shadow-md">
        <Figure label={label} figure={figure} detail={detail}>
          <ChevronRight
            className="ml-auto size-4 shrink-0 self-center text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-foreground"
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
    <CardContent className="flex gap-2 px-4">
      <div className="min-w-0 space-y-1">
        <p className="truncate font-medium text-muted-foreground text-xs uppercase tracking-wide">{label}</p>
        <p className="flex items-baseline gap-2">
          <span className="font-semibold text-2xl tabular-nums tracking-tight">{figure}</span>
          <span className="truncate text-muted-foreground text-xs">{detail}</span>
        </p>
      </div>
      {children}
    </CardContent>
  )
}
