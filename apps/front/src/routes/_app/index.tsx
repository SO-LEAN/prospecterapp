import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { Suspense } from 'react'
import { useTranslation } from 'react-i18next'
import { PlanAnExchange } from '@/app/layout/plan-an-exchange'
import { AddAToDo } from '@/app/layout/to-do-with-someone'
import { myFirstName } from '@/features/account/me'
import { accountQuery } from '@/features/account/queries'
import { ContactToAttachLine } from '@/features/contacts-to-attach/components/contact-to-attach-line'
import { DashboardFigures } from '@/features/dashboard/components/dashboard-figures'
import { SalesClimate } from '@/features/dashboard/components/sales-climate'
import { TerrainPreview } from '@/features/dashboard/components/terrain-preview'
import { dashboardQuery } from '@/features/dashboard/queries'
import { startOfDay } from '@/features/exchanges/calendar/dates'
import { DayAgenda, DayAgendaSkeleton } from '@/features/exchanges/my-day/components/day-agenda'
import { UpcomingFigure } from '@/features/exchanges/my-day/components/upcoming-figure'
import { myDayQuery } from '@/features/exchanges/my-day/queries'
import { DaySummary } from '@/features/exchanges/to-process/components/day-summary'
import { ExchangesToProcessCard } from '@/features/exchanges/to-process/components/exchanges-to-process-card'
import { exchangesToProcessQuery } from '@/features/exchanges/to-process/queries'
import { ToDoLine } from '@/features/to-dos/components/to-do-line'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useHolidayCalendar } from '@/shared/hooks/use-holiday-calendar'
import { formatDayTitleAndWeek } from '@/shared/lib/format'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { Skeleton } from '@/shared/ui/skeleton'

export const Route = createFileRoute('/_app/')({
  loader: ({ context: { queryClient } }) => {
    void queryClient.prefetchQuery(myDayQuery(startOfDay(new Date())))
    void queryClient.prefetchQuery(exchangesToProcessQuery())
    return Promise.all([
      queryClient.ensureQueryData(dashboardQuery()),
      ensureSharedQueryData(queryClient, accountQuery()),
    ])
  },
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Today,
})

/**
 * « Aujourd’hui », the home page: the greeting and my day in a sentence, then what I have to process beside my day's
 * agenda, under the appointments to come. My other figures follow on one discreet line. The sales climate of the next
 * weeks comes last, beside where my organizations stand.
 */
function Today() {
  const { t } = useTranslation()
  const { data: dashboard } = useSuspenseQuery(dashboardQuery())
  const { data: account } = useSuspenseQuery(accountQuery())
  const holidayCalendar = useHolidayCalendar()

  return (
    <div className="space-y-8">
      <PageHeader
        title={t('dashboard.greeting', { name: myFirstName(account) })}
        description={
          <Suspense fallback={formatDayTitleAndWeek(new Date())}>
            <DaySummary />
          </Suspense>
        }
      />

      <div className="space-y-4">
        <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-5">
          <div className="lg:col-span-3">
            <Suspense>
              <ExchangesToProcessCard
                toDoLine={({ toDo, daysOverdue }, onTickedOff) => (
                  <ToDoLine toDo={toDo} daysOverdue={daysOverdue} onTickedOff={onTickedOff} />
                )}
                contactToAttachLine={(contact) => <ContactToAttachLine contact={contact} />}
                addAToDo={<AddAToDo />}
              />
            </Suspense>
          </div>
          <div className="grid gap-4 lg:col-span-2">
            <Suspense fallback={<Skeleton className="h-24 rounded-card" />}>
              <UpcomingFigure />
            </Suspense>
            <Suspense fallback={<DayAgendaSkeleton />}>
              <DayAgenda plan={<PlanAnExchange />} />
            </Suspense>
          </div>
        </div>
        <DashboardFigures stats={dashboard.stats} />
      </div>

      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-5">
        <div className="lg:col-span-3">
          <SalesClimate today={new Date()} calendar={holidayCalendar} />
        </div>
        <div className="lg:col-span-2">
          <TerrainPreview markers={dashboard.markers} stats={dashboard.stats} />
        </div>
      </div>
    </div>
  )
}
