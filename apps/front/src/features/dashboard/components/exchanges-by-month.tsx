import { useTranslation } from 'react-i18next'
import { formatMonth } from '@/shared/lib/format'
import type { DashboardStats } from '../queries'

export function ExchangesByMonth({ months }: { months: DashboardStats['exchangesByMonth'] }) {
  const { t } = useTranslation()
  const named = months.map((month) =>
    t('dashboard.figures.monthExchanges', { month: formatMonth(month.month), count: month.exchanges }),
  )
  const busiest = Math.max(0, ...months.map(({ exchanges }) => exchanges))

  return (
    <div className="inline-flex items-center gap-1.5">
      <span
        role="img"
        aria-label={t('dashboard.figures.exchangesByMonthChart', { months: named.join(' ; ') })}
        className="inline-flex h-4 items-end gap-0.5 border-border border-b"
      >
        {months.map((month, index) => (
          <span
            key={month.month}
            data-testid="month-bar"
            title={named[index]}
            className="w-1.5 rounded-t-[1px] bg-chart-1"
            style={{ height: `${shareOf(month.exchanges, busiest)}%` }}
          />
        ))}
      </span>
      <span>{t('dashboard.figures.exchangesByMonth')}</span>
    </div>
  )
}

function shareOf(exchanges: number, busiest: number): number {
  return busiest === 0 ? 0 : (exchanges / busiest) * 100
}
