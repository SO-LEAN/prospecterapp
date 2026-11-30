import { keepPreviousData, useInfiniteQuery } from '@tanstack/react-query'
import { createFileRoute, Link, useNavigate } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { Building2, List, Map as MapIcon, Plus, Search, SearchX, X } from 'lucide-react'
import { useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { GestureOnTheResult, type Started } from '@/app/gestures/gesture-on-the-result'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import { OrganizationsMap } from '@/features/organizations/components/organizations-map'
import { OrganizationsTable } from '@/features/organizations/components/organizations-table'
import { type OrganizationSummary, organizationSlicesQuery } from '@/features/organizations/queries'
import { ensureSharedInfiniteQueryData } from '@/shared/api/ensure-shared-query-data'
import { useSearchAsYouType } from '@/shared/hooks/use-search-as-you-type'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { Input } from '@/shared/ui/input'
import { Kbd } from '@/shared/ui/kbd'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/shared/ui/tabs'

const searchSchema = z.object({
  q: z.string().catch('').default(''),
  view: z.enum(['list', 'map']).catch('list').default('list'),
})

const viewNamed = (value: string) => searchSchema.shape.view.parse(value)

/**
 * The URL holds the search and the view, as a table or a map, so they can be shared and the back button works. The
 * list comes one slice after another.
 */
export const Route = createFileRoute('/_app/organizations/')({
  validateSearch: zodValidator(searchSchema),
  loaderDeps: ({ search: { q } }) => ({ q }),
  loader: ({ context, deps }) =>
    ensureSharedInfiniteQueryData(context.queryClient, organizationSlicesQuery(deps.q)),
  pendingComponent: () => <PageSkeleton rows={6} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Organizations,
})

function Organizations() {
  const { t } = useTranslation()
  const search = Route.useSearch()
  const navigate = useNavigate({ from: Route.fullPath })
  const { data, isPlaceholderData, hasNextPage, fetchNextPage, isFetchingNextPage } = useInfiniteQuery({
    ...organizationSlicesQuery(search.q),
    placeholderData: keepPreviousData,
  })
  const items = data?.pages.flatMap((slice) => slice.items) ?? []
  const startProspectingButton = data?.pages[0]?._links.startProspecting && (
    <Button asChild>
      <Link to="/organizations/new">
        <Plus /> {t('organizations.new')}
      </Link>
    </Button>
  )
  const [query, setQuery] = useSearchAsYouType(search.q, (q) =>
    navigate({ search: (previous) => ({ ...previous, q }), replace: true }),
  )
  const [started, setStarted] = useState<Started | null>(null)
  /** What had the focus when the gesture started: the row's link or button, which gets it back once the dialog closes. */
  const startedFrom = useRef<HTMLElement | null>(null)

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('organizations.title')}
        description={t('organizations.subtitle')}
        actions={startProspectingButton}
      />

      <Tabs
        value={search.view}
        onValueChange={(view) =>
          void navigate({ search: (previous) => ({ ...previous, view: viewNamed(view) }) })
        }
        className="gap-6"
      >
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="relative w-full max-w-md">
            <Search
              className="-translate-y-1/2 pointer-events-none absolute top-1/2 left-3 size-4 text-muted-foreground"
              aria-hidden
            />
            <Input
              type="search"
              value={query}
              onChange={(event) => setQuery(event.target.value)}
              placeholder={t('organizations.searchPlaceholder')}
              aria-label={t('organizations.searchPlaceholder')}
              className="pl-9"
            />
          </div>
          <TabsList aria-label={t('organizations.views.title')}>
            <TabsTrigger value="list">
              <List aria-hidden /> {t('organizations.views.list')}
            </TabsTrigger>
            <TabsTrigger value="map">
              <MapIcon aria-hidden /> {t('organizations.views.map')}
            </TabsTrigger>
          </TabsList>
        </div>

        {data && items.length === 0 ? (
          search.q ? (
            <EmptyState
              icon={SearchX}
              title={t('organizations.noResult.title')}
              description={t('organizations.noResult.description', { query: search.q })}
              action={
                <Button variant="outline" onClick={() => setQuery('')}>
                  <X /> {t('organizations.noResult.clear')}
                </Button>
              }
            />
          ) : (
            <EmptyState
              icon={Building2}
              title={t('organizations.empty.title')}
              description={t('organizations.empty.description')}
              action={startProspectingButton}
            />
          )
        ) : (
          <div className={cn('transition-opacity', isPlaceholderData && 'opacity-60')}>
            <TabsContent value="map">
              <OrganizationsMap organizations={items} searched={search.q !== ''} />
            </TabsContent>
            <TabsContent value="list">
              <OrganizationsTable
                organizations={items}
                onGesture={(gesture, organization) => {
                  startedFrom.current =
                    document.activeElement instanceof HTMLElement ? document.activeElement : null
                  setStarted({ gesture, chosen: chosenOf(organization) })
                }}
              />
            </TabsContent>
          </div>
        )}

        <div className="flex flex-wrap items-center justify-between gap-3">
          {search.view === 'list' && <KeysLegend />}
          {hasNextPage && (
            <Button variant="outline" onClick={() => void fetchNextPage()} disabled={isFetchingNextPage}>
              {t('common.loadMore')}
            </Button>
          )}
        </div>
      </Tabs>

      <GestureOnTheResult
        started={started}
        onClose={() => setStarted(null)}
        onCloseAutoFocus={(event) => {
          event.preventDefault()
          startedFrom.current?.focus()
        }}
      />
    </div>
  )
}

const chosenOf = ({ id, name }: OrganizationSummary): Chosen => ({ kind: 'organization', id, name })

/** The keys the table answers to, shown on wide screens. */
function KeysLegend() {
  const { t } = useTranslation()

  return (
    <p className="hidden flex-wrap items-center gap-x-3 gap-y-1 text-muted-foreground text-xs md:flex">
      {KEYS.map(({ keys, label }) => (
        <span key={label} className="inline-flex items-center gap-1">
          {keys.map((key) => (
            <Kbd key={key}>{key}</Kbd>
          ))}
          {t(label)}
        </span>
      ))}
    </p>
  )
}

const KEYS = [
  { keys: ['↑', '↓'], label: 'organizations.table.keys.move' },
  { keys: ['↵'], label: 'organizations.table.keys.open' },
  { keys: ['L'], label: 'organizations.table.keys.note' },
  { keys: ['P'], label: 'organizations.table.keys.plan' },
  { keys: ['A'], label: 'organizations.table.keys.toDo' },
] as const
