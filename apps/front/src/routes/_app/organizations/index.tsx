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
import {
  type OrganizationInList,
  type OrganizationSummary,
  organizationSlicesQuery,
  taggedOrganizationSlicesQuery,
} from '@/features/organizations/queries'
import { TagsFilter } from '@/features/tags/components/tags-filter'
import { ensureSharedInfiniteQueryData } from '@/shared/api/ensure-shared-query-data'
import { chosenTagsIn, searchOfTags } from '@/shared/api/tagged-contacts'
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
  /** A number when its only tag is a department (`?tags=67`), read as text. */
  tags: z.coerce.string().catch('').default(''),
  view: z.enum(['list', 'map']).catch('list').default('list'),
})

const viewNamed = (value: string) => searchSchema.shape.view.parse(value)

/**
 * The URL holds the search and the view, as a table or a map, so they can be shared and the back button works. The
 * search is by text or by tags, never both at once. The tag search finds the organizations that carry all the tags,
 * and counts them. The list comes one slice after another.
 */
export const Route = createFileRoute('/_app/organizations/')({
  validateSearch: zodValidator(searchSchema),
  loaderDeps: ({ search: { q, tags } }) => ({ q, tags }),
  loader: ({ context, deps }) =>
    deps.tags
      ? context.queryClient.ensureInfiniteQueryData(taggedOrganizationSlicesQuery(deps.tags))
      : ensureSharedInfiniteQueryData(context.queryClient, organizationSlicesQuery(deps.q)),
  pendingComponent: () => <PageSkeleton rows={6} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Organizations,
})

function Organizations() {
  const { t } = useTranslation()
  const search = Route.useSearch()
  const navigate = useNavigate({ from: Route.fullPath })
  const chosen = chosenTagsIn(search.tags)
  const list = useOrganizationList(search.q, search.tags)
  const searched = search.q !== '' || chosen.length > 0
  /** The map places only what a search found: without one, the list's next slice would change nothing on screen. */
  const offersTheNextSlice = search.view === 'list' || searched
  const startProspectingButton = list.startsProspecting && (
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
          <div className="w-full max-w-md space-y-3">
            {!search.tags && (
              <div className="relative">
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
            )}
            <TagsFilter
              searching="organizations"
              chosen={chosen}
              onChange={(tags) =>
                navigate({ search: (previous) => ({ view: previous.view, q: '', tags: searchOfTags(tags) }) })
              }
            />
            {list.found !== undefined && (
              <p className="text-muted-foreground text-sm">
                {t('organizations.found', { count: list.found })}
              </p>
            )}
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

        {list.loaded && list.items.length === 0 ? (
          chosen.length > 0 ? (
            <EmptyState
              icon={SearchX}
              title={t('organizations.noneTagged.title')}
              description={t('organizations.noneTagged.description')}
            />
          ) : search.q ? (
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
          <div className={cn('transition-opacity', list.isPlaceholderData && 'opacity-60')}>
            <TabsContent value="map">
              <OrganizationsMap organizations={list.items} searched={searched} />
            </TabsContent>
            <TabsContent value="list">
              <OrganizationsTable
                organizations={list.items}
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
          {offersTheNextSlice && list.hasNextPage && (
            <Button
              variant="outline"
              onClick={() => void list.fetchNextPage()}
              disabled={list.isFetchingNextPage}
            >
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

/**
 * The organizations found by text, or, once a tag is chosen, the organizations that carry every chosen tag, with their
 * count. The list shown links whether the member may start prospecting.
 */
function useOrganizationList(q: string, tags: string) {
  const byText = useInfiniteQuery({
    ...organizationSlicesQuery(q),
    placeholderData: keepPreviousData,
    enabled: !tags,
  })
  const byTags = useInfiniteQuery({
    ...taggedOrganizationSlicesQuery(tags),
    placeholderData: keepPreviousData,
    enabled: !!tags,
  })
  const shown = tags ? byTags : byText
  const items: OrganizationInList[] = shown.data?.pages.flatMap((slice) => slice.items) ?? []

  return {
    items,
    loaded: shown.data !== undefined,
    found: tags ? byTags.data?.pages[0]?.found : undefined,
    startsProspecting: shown.data?.pages[0]?._links.startProspecting !== undefined,
    isPlaceholderData: shown.isPlaceholderData,
    hasNextPage: shown.hasNextPage,
    fetchNextPage: shown.fetchNextPage,
    isFetchingNextPage: shown.isFetchingNextPage,
  }
}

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
