import { Link, type LinkOptions } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { formatNumber } from '@/shared/lib/format'

/** Where a figure leads, and that place's name in the figure's accessible label. */
export type Destination = { link: LinkOptions; name: string }

type FigureProps = { count: number; label: string; destination?: Destination }

/**
 * A count and what it counts, as an item of a discreet line of figures. With a destination, it is a link whose name
 * says where it leads.
 */
export function Figure({ count, label, destination }: FigureProps) {
  const { t } = useTranslation()
  const figure = formatNumber(count)
  const written = (
    <>
      <span className="font-semibold text-foreground tabular-nums">{figure}</span> <span>{label}</span>
    </>
  )

  return (
    <li>
      {destination ? (
        <Link
          {...destination.link}
          aria-label={t('dashboard.figures.leadsTo', { figure, label, destination: destination.name })}
          className="rounded-sm underline-offset-4 ring-offset-background hover:text-foreground hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
        >
          {written}
        </Link>
      ) : (
        written
      )}
    </li>
  )
}
