import { createFileRoute, useNavigate } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { z } from 'zod'
import { CalendarPage } from '@/features/exchanges/calendar/components/calendar-page'
import { CalendarSkeleton } from '@/features/exchanges/calendar/components/calendar-skeleton'
import { dayOf, isDay, parseDay, periodOf, VIEWS, type View } from '@/features/exchanges/calendar/dates'
import { LEGEND } from '@/features/exchanges/calendar/legend'
import { calendarQuery } from '@/features/exchanges/calendar/queries'
import { defaultView } from '@/features/exchanges/calendar/view'
import { InterlocutorSearch } from '@/features/organizations/components/interlocutor-search'
import { ToDoBox } from '@/features/to-dos/components/to-do-box'
import { useReviseToDo } from '@/features/to-dos/mutations'
import { readMySalesCalendarAround } from '@/shared/hooks/use-sales-calendar'
import { ErrorState } from '@/shared/ui/feedback/error-state'

const searchSchema = z.object({
  view: z.enum(VIEWS).optional().catch(undefined),
  date: z.string().refine(isDay).optional().catch(undefined),
  hide: z.array(z.enum(LEGEND)).optional().catch(undefined),
})

type Shown = { view: View; day: Date }

/** What the URL says, or else the view that suits the screen, on today. */
const shownBy = ({ view, date }: z.infer<typeof searchSchema>): Shown => ({
  view: view ?? defaultView(),
  day: parseDay(date ?? ''),
})

/** The search that shows this view on this day and keeps what the legend hides. */
const showing =
  (view: View, day: Date) =>
  (former: z.infer<typeof searchSchema>): z.infer<typeof searchSchema> => ({
    ...former,
    view,
    date: dayOf(day),
  })

/** My calendar. The URL holds its view, its day and what its legend hides, so the back button and a reload keep them. */
export const Route = createFileRoute('/_app/calendar')({
  validateSearch: zodValidator(searchSchema),
  loaderDeps: ({ search: { view, date } }) => ({ view, date }),
  loader: ({ context, deps }) => {
    const { view, day } = shownBy(deps)
    return Promise.all([
      context.queryClient.ensureQueryData(calendarQuery(periodOf(view, day))),
      readMySalesCalendarAround(context.queryClient, day),
    ])
  },
  pendingComponent: () => <CalendarSkeleton />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Calendar,
})

function Calendar() {
  const search = Route.useSearch()
  const { view, day } = shownBy(search)
  const navigate = useNavigate({ from: Route.fullPath })
  const revise = useReviseToDo({ fromAForm: false })

  return (
    <CalendarPage
      view={view}
      day={day}
      onShow={(shownView, shownDay) => navigate({ search: showing(shownView, shownDay) })}
      onShowToday={(shownView, today) => navigate({ search: showing(shownView, today), resetScroll: false })}
      hidden={search.hide ?? []}
      onFilter={(hide) => navigate({ search: (former) => ({ ...former, hide }) })}
      interlocutorSearch={(onChoose) => <InterlocutorSearch onChoose={onChoose} />}
      toDoBox={(toDo) => <ToDoBox toDo={toDo} undoable />}
      reviseToDo={(link, body) => revise.mutate({ link, body })}
    />
  )
}
