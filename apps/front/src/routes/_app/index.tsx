import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute } from '@tanstack/react-router'
import { Suspense, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { PlanAnExchange } from '@/app/layout/plan-an-exchange'
import { AddAToDo } from '@/app/layout/to-do-with-someone'
import { myFirstName } from '@/features/account/me'
import { accountQuery } from '@/features/account/queries'
import { ContactToAttachLine } from '@/features/contacts-to-attach/components/contact-to-attach-line'
import { DashboardFigures } from '@/features/dashboard/components/dashboard-figures'
import { OpportunityFigures } from '@/features/dashboard/components/opportunity-figures'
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
import { SleepingOpportunitiesCard } from '@/features/opportunities/sleeping/components/sleeping-opportunities-card'
import { sleepingOpportunitiesQuery } from '@/features/opportunities/sleeping/queries'
import { ToFollowUpCard } from '@/features/organizations/to-follow-up/components/to-follow-up-card'
import { whoToFollowUpQuery } from '@/features/organizations/to-follow-up/queries'
import { ToDoLine } from '@/features/to-dos/components/to-do-line'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useSalesCalendar } from '@/shared/hooks/use-sales-calendar'
import { formatDayTitleAndWeek } from '@/shared/lib/format'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'

export const Route = createFileRoute('/_app/')({
  loader: ({ context: { queryClient } }) => {
    void queryClient.prefetchQuery(myDayQuery(startOfDay(new Date())))
    void queryClient.prefetchQuery(exchangesToProcessQuery())
    void queryClient.prefetchQuery(whoToFollowUpQuery())
    void queryClient.prefetchQuery(sleepingOpportunitiesQuery())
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
 * « Aujourd’hui », the home page: the greeting and my day in a sentence, then a grid whose blocks keep their place,
 * full or empty. What I have to process takes two thirds beside my day's agenda. The organizations to follow up take
 * two thirds below, beside the opportunities that sleep. The sales climate of the next weeks takes two thirds below
 * them, beside where my organizations stand. My figures close the page on one discreet line.
 */
function Today() {
  const { t } = useTranslation()
  const { data: dashboard } = useSuspenseQuery(dashboardQuery())
  const { data: account } = useSuspenseQuery(accountQuery())
  const [today] = useState(() => new Date())
  const holidayCalendar = useSalesCalendar(today)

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

      <div data-testid="today-grid" className="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div className="xl:col-span-2 [&>[data-slot=card]]:h-full">
          <Suspense>
            <ExchangesToProcessCard
              toDoLine={({ toDo, daysOverdue }, onTickedOff, onLeave) => (
                <ToDoLine toDo={toDo} daysOverdue={daysOverdue} onTickedOff={onTickedOff} onLeave={onLeave} />
              )}
              contactToAttachLine={(contact) => <ContactToAttachLine contact={contact} />}
              addAToDo={<AddAToDo />}
            />
          </Suspense>
        </div>
        <div className="[&>[data-slot=card]]:h-full">
          <Suspense fallback={<DayAgendaSkeleton />}>
            <DayAgenda plan={<PlanAnExchange />} />
          </Suspense>
        </div>
        <div className="xl:col-span-2 [&>[data-slot=card]]:h-full">
          <Suspense>
            <ToFollowUpCard />
          </Suspense>
        </div>
        <div className="[&>[data-slot=card]]:h-full">
          <Suspense>
            <SleepingOpportunitiesCard />
          </Suspense>
        </div>
        <div className="xl:col-span-2">
          <SalesClimate today={today} calendar={holidayCalendar} />
        </div>
        <TerrainPreview markers={dashboard.markers} stats={dashboard.stats} />
        <div className="xl:col-span-3">
          <OpportunityFigures figures={dashboard.stats.opportunities} />
        </div>
      </div>

      <DashboardFigures stats={dashboard.stats}>
        <Suspense>
          <UpcomingFigure />
        </Suspense>
      </DashboardFigures>
    </div>
  )
}
