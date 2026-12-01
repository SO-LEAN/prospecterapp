import { Link, linkOptions } from '@tanstack/react-router'
import { useTranslation } from 'react-i18next'
import { formatNumber } from '@/shared/lib/format'
import type { Destination } from '@/shared/ui/stat-card'
import type { DashboardStats } from '../queries'

type Props = { stats: DashboardStats }

/**
 * The figures the API counts, on one discreet line under what I have to do: each count before what it counts. A figure
 * that a list or a map holds leads to it: the active organizations lead to their map.
 */
export function DashboardFigures({ stats }: Props) {
  const { t } = useTranslation()

  return (
    <ul
      aria-label={t('dashboard.figures.title')}
      className="flex flex-wrap items-center gap-x-4 gap-y-1 text-muted-foreground text-sm"
    >
      <Figure
        count={stats.activeOrganizations}
        label={t('dashboard.figures.activeOrganizations', { count: stats.activeOrganizations })}
        destination={{
          link: linkOptions({ to: '/organizations', search: { view: 'map' } }),
          name: t('dashboard.figures.destination.organizationsMap'),
        }}
      />
      <Figure
        count={stats.contacts}
        label={t('dashboard.figures.contacts', { count: stats.contacts })}
        destination={{
          link: linkOptions({ to: '/contacts' }),
          name: t('dashboard.figures.destination.contacts'),
        }}
      />
      <Figure count={stats.exchanges} label={t('dashboard.figures.exchanges', { count: stats.exchanges })} />
      <Figure
        count={stats.exchangesThisMonth}
        label={t('dashboard.figures.exchangesThisMonth', { count: stats.exchangesThisMonth })}
        destination={{
          link: linkOptions({ to: '/calendar', search: { view: 'month' } }),
          name: t('dashboard.figures.destination.calendar'),
        }}
      />
    </ul>
  )
}

type FigureProps = { count: number; label: string; destination?: Destination }

/** A count and what it counts. With a destination, it is a link whose name says where it leads. */
function Figure({ count, label, destination }: FigureProps) {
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
