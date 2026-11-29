import { linkOptions } from '@tanstack/react-router'
import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { formatMonthTitle, formatNumber } from '@/shared/lib/format'
import { StatCard } from '@/shared/ui/stat-card'
import type { DashboardStats } from '../queries'

type Props = {
  stats: DashboardStats
  /** The figures another feature counts, shown after these. */
  children?: ReactNode
}

/**
 * The figures the API counts, compact, each with the line that details it. The located organizations detail the
 * active ones. The figures given come after them.
 */
export function DashboardFigures({ stats, children }: Props) {
  const { t } = useTranslation()

  return (
    <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
      <StatCard
        label={t('dashboard.stats.activeOrganizations')}
        value={stats.activeOrganizations}
        detail={t('dashboard.stats.located', {
          count: stats.locatedOrganizations,
          figure: formatNumber(stats.locatedOrganizations),
        })}
        destination={{
          link: linkOptions({ to: '/organizations' }),
          name: t('dashboard.stats.destination.organizations'),
        }}
      />
      <StatCard
        label={t('dashboard.stats.contacts')}
        value={stats.contacts}
        detail={t('dashboard.stats.followed')}
        destination={{
          link: linkOptions({ to: '/contacts' }),
          name: t('dashboard.stats.destination.contacts'),
        }}
      />
      <StatCard
        label={t('dashboard.stats.exchanges')}
        value={stats.exchanges}
        detail={t('dashboard.stats.doneOrMissed')}
      />
      <StatCard
        label={t('dashboard.stats.exchangesThisMonth')}
        value={stats.exchangesThisMonth}
        detail={formatMonthTitle(new Date())}
        destination={{
          link: linkOptions({ to: '/calendar', search: { view: 'month' } }),
          name: t('dashboard.stats.destination.calendar'),
        }}
      />
      {children}
    </div>
  )
}
