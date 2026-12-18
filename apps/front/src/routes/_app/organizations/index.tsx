import { keepPreviousData, useInfiniteQuery } from '@tanstack/react-query'
import { createFileRoute, Link, useNavigate } from '@tanstack/react-router'
import { zodValidator } from '@tanstack/zod-adapter'
import { Building2, CalendarX2, List, Map as MapIcon, Plus, Search, SearchX, Upload, X } from 'lucide-react'
import { useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { z } from 'zod'
import { GestureButtons } from '@/app/gestures/card-gestures'
import {
  GestureOnTheResult,
  type ResultGesture,
  type Started,
  useGesturesOffered,
} from '@/app/gestures/gesture-on-the-result'
import { OrganizationExchangesAtAGlance } from '@/features/exchanges/components/exchanges-at-a-glance'
import type { Chosen } from '@/features/exchanges/components/with-the-chosen'
import { OrganizationListPreview } from '@/features/organizations/components/organization-list-preview'
import { OrganizationsMap } from '@/features/organizations/components/organizations-map'
import { OrganizationsTable } from '@/features/organizations/components/organizations-table'
import {
  ORGANIZATIONS_ORDERS,
  type OrganizationInList,
  type OrganizationSummary,
  type OrganizationsOrder,
  type OrganizationsView,
  organizationSlicesQuery,
  PROSPECTING_STATUSES,
  type ProspectingStatus,
  taggedOrganizationSlicesQuery,
} from '@/features/organizations/queries'
import { useIdsToFollowUp } from '@/features/organizations/to-follow-up/queries'
import { TagsFilter } from '@/features/tags/components/tags-filter'
import { ensureSharedInfiniteQueryData } from '@/shared/api/ensure-shared-query-data'
import { chosenTagsIn, searchOfTags } from '@/shared/api/tagged-contacts'
import { useChosenRow } from '@/shared/hooks/use-chosen-row'
import { holdsAllItsItems } from '@/shared/hooks/use-next-slices'
import { useReadingPane } from '@/shared/hooks/use-reading-pane'
import { useSearchAsYouType } from '@/shared/hooks/use-search-as-you-type'
import { chosenRowSearch } from '@/shared/lib/route-params'
import { cn } from '@/shared/lib/utils'
import { BesideTheList } from '@/shared/ui/beside-the-list'
import { Button } from '@/shared/ui/button'
import { ContinuousList } from '@/shared/ui/continuous-list'
import { EmptyState } from '@/shared/ui/feedback/empty-state'
import { ErrorState } from '@/shared/ui/feedback/error-state'
import { FilterToggle } from '@/shared/ui/filter-toggle'
import { Input } from '@/shared/ui/input'
import { Kbd } from '@/shared/ui/kbd'
import { PageHeader } from '@/shared/ui/page-header'
import { PageSkeleton } from '@/shared/ui/page-skeleton'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/shared/ui/select'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/shared/ui/tabs'
import { TEMPERATURES, type Temperature, TemperatureBadge } from '@/shared/ui/temperature-badge'

const searchSchema = z
  .object({
    q: z.string().catch('').default(''),
    /** A number when its only tag is a department (`?tags=67`), read as text. */
    tags: z.coerce.string().catch('').default(''),
    view: z.enum(['list', 'map']).catch('list').default('list'),
    order: z.enum(ORGANIZATIONS_ORDERS).optional().catch(undefined),
    withoutNextStep: z.literal(true).optional().catch(undefined),
    /** The statuses chosen, separated by commas, without a name that is no status. */
    status: z
      .string()
      .optional()
      .catch(undefined)
      .transform((status) => searchOfStatuses(chosenStatusesIn(status))),
    /** The temperatures chosen, separated by commas, without a name that is no temperature. */
    temperature: z
      .string()
      .optional()
      .catch(undefined)
      .transform((temperature) => searchOfTemperatures(chosenTemperaturesIn(temperature))),
  })
  .extend(chosenRowSearch.shape)

const viewNamed = (value: string) => searchSchema.shape.view.parse(value)

/**
 * The URL holds the search, the view, as a table or a map, and the chosen row, so they can be shared and the back
 * button works. The search is by text or by tags, never both at once. The tag search finds the organizations that
 * carry all the tags, and counts them. Both keep the order and the filters. The table loads its next slice by itself
 * once the member reaches its end (ADR 0246). The map of a search reads its slices by itself, up to its limit.
 */
export const Route = createFileRoute('/_app/organizations/')({
  validateSearch: zodValidator(searchSchema),
  loaderDeps: ({ search: { q, tags, order, withoutNextStep, status, temperature } }) => ({
    q,
    tags,
    order,
    withoutNextStep,
    status,
    temperature,
  }),
  loader: ({ context, deps: { q, tags, ...view } }) =>
    tags
      ? context.queryClient.ensureInfiniteQueryData(taggedOrganizationSlicesQuery(tags, view))
      : ensureSharedInfiniteQueryData(context.queryClient, organizationSlicesQuery(q, view)),
  pendingComponent: () => <PageSkeleton rows={6} />,
  errorComponent: ({ error, reset }) => <ErrorState error={error} reset={reset} />,
  component: Organizations,
})

function Organizations() {
  const { t } = useTranslation()
  const search = Route.useSearch()
  const navigate = useNavigate({ from: Route.fullPath })
  const chosen = chosenTagsIn(search.tags)
  const list = useOrganizationList(search.q, search.tags, {
    order: search.order,
    withoutNextStep: search.withoutNextStep,
    status: search.status,
    temperature: search.temperature,
  })
  const searched = search.q !== '' || chosen.length > 0
  const wantedOnTheMap = search.view === 'map' && searched ? PLACED_AT_MOST : 0
  const placed = list.items.slice(0, PLACED_AT_MOST)
  const loadingTheMap = useSlicesUpTo(wantedOnTheMap, list)
  const startProspectingButton = list.startsProspecting && (
    <Button asChild>
      <Link to="/organizations/new">
        <Plus /> {t('organizations.new')}
      </Link>
    </Button>
  )
  const importButton = (
    <Button asChild variant="outline">
      <Link to="/organizations/import">
        <Upload /> {t('organizations.importThem')}
      </Link>
    </Button>
  )
  const [query, setQuery] = useSearchAsYouType(search.q, (q) =>
    navigate({ search: (previous) => ({ ...previous, q }), replace: true }),
  )
  const pane = useReadingPane(list.items, { ...useChosenRow(), complete: list.complete })
  const toFollowUp = useIdsToFollowUp()
  const { previewed } = pane
  const [started, setStarted] = useState<Started | null>(null)
  /** What had the focus when the gesture started: the row's link or button, which gets it back once the dialog closes. */
  const startedFrom = useRef<HTMLElement | null>(null)
  /** Opens a gesture's dialog for an organization, and keeps what had the focus. */
  const start = (gesture: ResultGesture, organization: OrganizationInList) => {
    startedFrom.current = document.activeElement instanceof HTMLElement ? document.activeElement : null
    setStarted({ gesture, chosen: chosenOf(organization) })
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={t('organizations.title')}
        description={t('organizations.subtitle')}
        actions={
          list.startsProspecting && (
            <>
              {importButton}
              {startProspectingButton}
            </>
          )
        }
      />

      <Tabs
        value={search.view}
        onValueChange={(view) =>
          void navigate({ search: (previous) => ({ ...previous, view: viewNamed(view) }) })
        }
        className="gap-6"
      >
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="w-full max-w-2xl space-y-3">
            {!search.tags && (
              <div className="relative max-w-md">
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
                navigate({
                  search: ({ view, order, withoutNextStep, status, temperature }) => ({
                    view,
                    order,
                    withoutNextStep,
                    status,
                    temperature,
                    q: '',
                    tags: searchOfTags(tags),
                  }),
                })
              }
            />
            <div className="flex flex-wrap items-center gap-2">
              <OrderChoice
                order={search.order ?? 'newest'}
                onChange={(order) =>
                  navigate({
                    search: (previous) => ({ ...previous, order: withoutTheDefault(order) }),
                    replace: true,
                  })
                }
              />
              <WithoutNextStepFilter
                on={search.withoutNextStep === true}
                onChange={(on) =>
                  navigate({
                    search: (previous) => ({ ...previous, withoutNextStep: on || undefined }),
                    replace: true,
                  })
                }
              />
              <StatusFilter
                chosen={chosenStatusesIn(search.status)}
                onChange={(statuses) =>
                  navigate({
                    search: (previous) => ({ ...previous, status: searchOfStatuses(statuses) }),
                    replace: true,
                  })
                }
              />
              <TemperatureFilter
                chosen={chosenTemperaturesIn(search.temperature)}
                onChange={(temperatures) =>
                  navigate({
                    search: (previous) => ({
                      ...previous,
                      temperature: searchOfTemperatures(temperatures),
                    }),
                    replace: true,
                  })
                }
              />
            </div>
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
          ) : filtered(search) ? (
            <EmptyState
              icon={SearchX}
              title={t('organizations.noneFiltered.title')}
              description={t('organizations.noneFiltered.description')}
              action={
                <Button
                  variant="outline"
                  onClick={() =>
                    navigate({
                      search: (previous) => ({ ...previous, ...WITHOUT_FILTERS }),
                      replace: true,
                    })
                  }
                >
                  <X /> {t('organizations.noneFiltered.remove')}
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
              <OrganizationsMap
                organizations={placed}
                searched={searched}
                loading={loadingTheMap}
                notShown={notPlacedOf(list)}
              />
            </TabsContent>
            <TabsContent value="list">
              <BesideTheList
                preview={
                  previewed && (
                    <PreviewBeside organization={previewed} onGesture={start} onClose={pane.close} />
                  )
                }
              >
                <ContinuousList slices={list} loaded={list.items.length} seeks={pane.seeks}>
                  <OrganizationsTable
                    organizations={list.items}
                    toFollowUp={toFollowUp}
                    preview={{
                      previewed: previewed?.id ?? null,
                      landsOn: pane.landsOn,
                      onPreview: pane.preview,
                      onChoose: pane.choose,
                      onOpen: (organization) =>
                        navigate({
                          to: '/organizations/$organizationId',
                          params: { organizationId: organization.id },
                        }),
                      onClose: pane.close,
                    }}
                    onGesture={start}
                  />
                </ContinuousList>
              </BesideTheList>
            </TabsContent>
          </div>
        )}

        {search.view === 'list' && <KeysLegend />}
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

/** The most organizations of a search the map places: 25 slices, read one after another. */
const PLACED_AT_MOST = 500

/**
 * How many organizations the search found beyond those the map places: none while it found no more, `uncounted` when
 * the search counts none.
 */
function notPlacedOf({ items, hasNextPage, found }: ReturnType<typeof useOrganizationList>) {
  const leavesOutSome = items.length > PLACED_AT_MOST || (items.length === PLACED_AT_MOST && hasNextPage)
  if (!leavesOutSome) return 0
  return found === undefined ? 'uncounted' : found - PLACED_AT_MOST
}

const chosenOf = ({ id, name }: OrganizationSummary): Chosen => ({ kind: 'organization', id, name })

type PreviewBesideProps = {
  organization: OrganizationInList
  onGesture: (gesture: ResultGesture, organization: OrganizationInList) => void
  onClose: () => void
}

/**
 * An organization's preview beside the list, with the gestures its answers offer and its exchanges, which it reads once
 * it opens. The list keeps its search.
 */
function PreviewBeside({ organization, onGesture, onClose }: PreviewBesideProps) {
  const offered = useGesturesOffered(chosenOf(organization))

  return (
    <OrganizationListPreview
      organization={organization}
      gestures={<GestureButtons offered={offered} onStart={(gesture) => onGesture(gesture, organization)} />}
      exchanges={<OrganizationExchangesAtAGlance organizationId={organization.id} name={organization.name} />}
      onClose={onClose}
    />
  )
}

/**
 * The organizations found by text, or, once a tag is chosen, the organizations that carry every chosen tag, with their
 * count. Both come in the order and with the filters chosen. The list shown links whether the member may start
 * prospecting.
 */
function useOrganizationList(q: string, tags: string, view: OrganizationsView) {
  const byText = useInfiniteQuery({
    ...organizationSlicesQuery(q, view),
    placeholderData: keepPreviousData,
    enabled: !tags,
  })
  const byTags = useInfiniteQuery({
    ...taggedOrganizationSlicesQuery(tags, view),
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
    complete: holdsAllItsItems(shown),
    isPlaceholderData: shown.isPlaceholderData,
    hasNextPage: shown.hasNextPage,
    fetchNextPage: shown.fetchNextPage,
    isFetchingNextPage: shown.isFetchingNextPage,
    isFetching: shown.isFetching,
    isFetchNextPageError: shown.isFetchNextPageError,
  }
}

/**
 * Reads the list's next slice, one after another, until it holds as many organizations as wanted, it has no next
 * slice, or a slice fails. Tells whether it still reads.
 */
function useSlicesUpTo(
  wanted: number,
  {
    items,
    hasNextPage,
    isFetching,
    isFetchNextPageError,
    fetchNextPage,
  }: ReturnType<typeof useOrganizationList>,
) {
  const loaded = items.length
  const canRead = hasNextPage && !isFetchNextPageError
  useEffect(() => {
    if (canRead && loaded < wanted && !isFetching) void fetchNextPage()
  }, [canRead, loaded, wanted, isFetching, fetchNextPage])

  return canRead && loaded < wanted
}

/** The filters the list offers beside the search, none chosen. */
const WITHOUT_FILTERS = { status: undefined, temperature: undefined, withoutNextStep: undefined }

/** Whether the member chose one of the filters the list offers beside the search. */
const filtered = ({ status, temperature, withoutNextStep }: OrganizationsView) =>
  [status, temperature, withoutNextStep].some((filter) => filter !== undefined)

/** The order the organizations are listed in. */
function OrderChoice({
  order,
  onChange,
}: {
  order: OrganizationsOrder
  onChange: (order: OrganizationsOrder) => void
}) {
  const { t } = useTranslation()

  return (
    <Select value={order} onValueChange={(next) => onChange(orderNamed(next))}>
      <SelectTrigger className="w-auto" aria-label={t('organizations.order.title')}>
        <SelectValue />
      </SelectTrigger>
      <SelectContent>
        {ORGANIZATIONS_ORDERS.map((each) => (
          <SelectItem key={each} value={each}>
            {t(`organizations.order.${each}`)}
          </SelectItem>
        ))}
      </SelectContent>
    </Select>
  )
}

const orderNamed = (value: string) => z.enum(ORGANIZATIONS_ORDERS).parse(value)

/** The address names the order only when it is not the default, so the default list's address stays as it was. */
const withoutTheDefault = (order: OrganizationsOrder) => (order === 'newest' ? undefined : order)

/** Keeps only the organizations with neither an exchange planned nor a to-do left, or lists them all again. */
function WithoutNextStepFilter({ on, onChange }: { on: boolean; onChange: (on: boolean) => void }) {
  const { t } = useTranslation()

  return (
    <FilterToggle pressed={on} onPressedChange={onChange}>
      <CalendarX2 aria-hidden /> {t('organizations.withoutNextStep')}
    </FilterToggle>
  )
}

/** The statuses the address names, separated by commas. It ignores a name that is no status. */
const chosenStatusesIn = (status: string | undefined): ProspectingStatus[] =>
  PROSPECTING_STATUSES.filter((each) => status?.split(',').includes(each))

/** The statuses as the address and the search name them, or nothing when none is chosen. */
const searchOfStatuses = (statuses: ProspectingStatus[]) =>
  statuses.length === 0 ? undefined : statuses.join(',')

/** Keeps only the organizations of the statuses chosen, one or more, or lists them all when none is. */
function StatusFilter({
  chosen,
  onChange,
}: {
  chosen: ProspectingStatus[]
  onChange: (statuses: ProspectingStatus[]) => void
}) {
  const { t } = useTranslation()
  const toggled = (status: ProspectingStatus) =>
    PROSPECTING_STATUSES.filter((each) => (each === status) !== chosen.includes(each))

  return (
    <fieldset className="flex flex-wrap gap-1">
      <legend className="sr-only">{t('organizations.table.status')}</legend>
      {PROSPECTING_STATUSES.map((status) => (
        <FilterToggle
          key={status}
          size="sm"
          pressed={chosen.includes(status)}
          onPressedChange={() => onChange(toggled(status))}
        >
          {t(`organizations.prospectingStatuses.${status}`)}
        </FilterToggle>
      ))}
    </fieldset>
  )
}

/** The temperatures the address names, separated by commas. It ignores a name that is no temperature. */
const chosenTemperaturesIn = (temperature: string | undefined): Temperature[] =>
  TEMPERATURES.filter((each) => temperature?.split(',').includes(each))

/** The temperatures as the address and the search name them, or nothing when none is chosen. */
const searchOfTemperatures = (temperatures: Temperature[]) =>
  temperatures.length === 0 ? undefined : temperatures.join(',')

/** Keeps only the organizations of the temperatures chosen, one or more, or lists them all when none is. */
function TemperatureFilter({
  chosen,
  onChange,
}: {
  chosen: Temperature[]
  onChange: (temperatures: Temperature[]) => void
}) {
  const { t } = useTranslation()
  const toggled = (temperature: Temperature) =>
    TEMPERATURES.filter((each) => (each === temperature) !== chosen.includes(each))

  return (
    <fieldset className="flex flex-wrap gap-1">
      <legend className="sr-only">{t('temperatures.title')}</legend>
      {TEMPERATURES.map((temperature) => (
        <Button
          key={temperature}
          size="sm"
          variant={chosen.includes(temperature) ? 'secondary' : 'outline'}
          aria-pressed={chosen.includes(temperature)}
          onClick={() => onChange(toggled(temperature))}
        >
          <TemperatureBadge temperature={temperature} />
        </Button>
      ))}
    </fieldset>
  )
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
  { keys: ['↵'], label: 'organizations.table.keys.previewThenOpen' },
  { keys: ['Échap'], label: 'organizations.table.keys.close' },
  { keys: ['L'], label: 'organizations.table.keys.note' },
  { keys: ['P'], label: 'organizations.table.keys.plan' },
  { keys: ['A'], label: 'organizations.table.keys.toDo' },
] as const
