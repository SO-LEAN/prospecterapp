import { useSuspenseQuery } from '@tanstack/react-query'
import { createFileRoute, Link } from '@tanstack/react-router'
import { ArrowRight } from 'lucide-react'
import { Suspense } from 'react'
import { useTranslation } from 'react-i18next'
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
import { OrganizationCard } from '@/features/organizations/components/organization-card'
import { organizationsQuery } from '@/features/organizations/queries'
import { ToDoLine } from '@/features/to-dos/components/to-do-line'
import { ensureSharedQueryData } from '@/shared/api/ensure-shared-query-data'
import { useHolidayCalendar } from '@/shared/hooks/use-holiday-calendar'
import { formatDayTitleAndWeek } from '@/shared/lib/format'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardHeader, CardTitle } from '@/shared/ui/card'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { Skeleton } from '@/shared/ui/skeleton'

const RECENT = 4
const recentQuery = () => organizationsQuery('')

export const Route = createFileRoute('/_app/')({
  loader: ({ context: { queryClient } }) => {
    void queryClient.prefetchQuery(myDayQuery(startOfDay(new Date())))
    void queryClient.prefetchQuery(exchangesToProcessQuery())
    return Promise.all([
      ensureSharedQueryData(queryClient, dashboardQuery()),
      ensureSharedQueryData(queryClient, accountQuery()),
      queryClient.ensureQueryData(recentQuery()),
    ])
  },
  pendingComponent: () => <PageSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Today,
})

/**
 * « Aujourd’hui », the home page: the greeting and my day in a sentence, then the figures. What I have to process
 * comes next, beside my day's agenda. The sales climate of the next weeks follows, beside where my organizations stand.
 */
function Today() {
  const { t } = useTranslation()
  const { data: dashboard } = useSuspenseQuery(dashboardQuery())
  const { data: account } = useSuspenseQuery(accountQuery())
  const { data: recent } = useSuspenseQuery(recentQuery())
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

      <DashboardFigures stats={dashboard.stats}>
        <Suspense fallback={<Skeleton className="row-span-3 min-h-20 rounded-card" />}>
          <UpcomingFigure />
        </Suspense>
      </DashboardFigures>

      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-5">
        <div className="lg:col-span-3">
          <Suspense>
            <ExchangesToProcessCard
              toDoLine={({ toDo, daysOverdue }, onTickedOff) => (
                <ToDoLine toDo={toDo} daysOverdue={daysOverdue} onTickedOff={onTickedOff} />
              )}
              contactToAttachLine={(contact) => <ContactToAttachLine contact={contact} />}
            />
          </Suspense>
        </div>
        <div className="lg:col-span-2">
          <Suspense fallback={<DayAgendaSkeleton />}>
            <DayAgenda />
          </Suspense>
        </div>
      </div>

      <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-5">
        <div className="lg:col-span-3">
          <SalesClimate today={new Date()} calendar={holidayCalendar} />
        </div>
        <div className="lg:col-span-2">
          <TerrainPreview
            markers={dashboard.markers}
            activeOrganizations={dashboard.stats.activeOrganizations}
            locatedOrganizations={dashboard.stats.locatedOrganizations}
          />
        </div>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle>{t('dashboard.recent.title')}</CardTitle>
            <CardAction>
              <Button variant="ghost" size="sm" asChild>
                <Link to="/organizations">
                  {t('dashboard.recent.viewAll')} <ArrowRight />
                </Link>
              </Button>
            </CardAction>
          </CardHeader>
          <CardContent className="space-y-3">
            {recent.items.length === 0 && (
              <p className="text-muted-foreground text-sm">{t('dashboard.recent.empty')}</p>
            )}
            {recent.items.slice(0, RECENT).map((organization) => (
              <OrganizationCard key={organization.id} organization={organization} />
            ))}
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
