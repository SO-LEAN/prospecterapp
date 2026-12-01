import { useInfiniteQuery } from '@tanstack/react-query'
import { Link } from '@tanstack/react-router'
import { type ReactNode, useId } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from '@/shared/ui/button'
import { GeoMap, type MapMarker } from '@/shared/ui/map/geo-map'
import { OrganizationAvatar } from '@/shared/ui/organization-avatar'
import { localityOf } from '../locality'
import { type OrganizationSummary, organizationsToLocateSlicesQuery } from '../queries'
import { ADDRESS_SECTION } from '../sections'
import { OrganizationPreview } from './organization-preview'

type Props = {
  organizations: OrganizationSummary[]
  /** Whether the organizations are what a search found, or only the list's first ones. */
  searched: boolean
  /** Whether the search's next organizations are still on their way. */
  loading?: boolean
  /** How many organizations the search found beyond what the map places, `uncounted` when the search counts none. */
  notShown?: number | 'uncounted'
}

/**
 * The organizations the search found: the located ones on the map, the others beside it. Without a search, the map
 * places none and invites the member to search, and the panel beside it lists every organization to locate, as many
 * as Reporting counts. While the search's next organizations arrive, the map says it still loads them. Beyond its
 * limit, it says how many it leaves out, and invites the member to narrow the search. A marker opens the
 * organization's quick look. An unlocated organization leads to its address section, to complete its address.
 */
export function OrganizationsMap({ organizations, searched, loading = false, notShown = 0 }: Props) {
  const { t } = useTranslation()
  const unlocated = organizations.filter((organization) => !organization.location)
  const markers = searched ? organizations.flatMap(markerOf) : []
  const panel = searched ? (
    unlocated.length > 0 && <UnlocatedOrganizations organizations={unlocated} count={unlocated.length} />
  ) : (
    <OrganizationsToLocate />
  )

  return (
    <div className="flex flex-col gap-6 lg:flex-row">
      <div className="relative h-[60vh] min-h-96 lg:min-w-0 lg:flex-1">
        <GeoMap
          className="h-full"
          markers={markers}
          renderPopup={(marker) => (
            <OrganizationPreview id={marker.id} name={marker.label} logoUrl={marker.imageUrl} />
          )}
        />
        <MapNotices>
          {!searched && <MapNotice>{t('organizations.map.searchToPlace')}</MapNotice>}
          {searched && !loading && markers.length === 0 && (
            <MapNotice>{t('organizations.map.noneLocated')}</MapNotice>
          )}
          {notShown === 'uncounted' ? (
            <MapNotice>{t('organizations.map.othersNotShown')}</MapNotice>
          ) : (
            notShown > 0 && <MapNotice>{t('organizations.map.notShown', { count: notShown })}</MapNotice>
          )}
          {loading && <MapNotice role="status">{t('organizations.map.loading')}</MapNotice>}
        </MapNotices>
      </div>
      {panel}
    </div>
  )
}

/** Every organization to locate, one slice after another, announced with Reporting's count. */
function OrganizationsToLocate() {
  const { t } = useTranslation()
  const { data, hasNextPage, fetchNextPage, isFetchingNextPage } = useInfiniteQuery(
    organizationsToLocateSlicesQuery(),
  )
  const count = data?.pages[0]?.count ?? 0
  if (count === 0) return null

  return (
    <UnlocatedOrganizations organizations={data?.pages.flatMap((slice) => slice.items) ?? []} count={count}>
      {hasNextPage && (
        <Button
          variant="outline"
          size="sm"
          onClick={() => void fetchNextPage()}
          disabled={isFetchingNextPage}
        >
          {t('common.loadMore')}
        </Button>
      )}
    </UnlocatedOrganizations>
  )
}

/** The lines laid over the map's top, one under the other. */
function MapNotices({ children }: { children: ReactNode }) {
  return (
    <div className="-translate-x-1/2 pointer-events-none absolute top-4 left-1/2 z-10 flex w-max max-w-[calc(100%-2rem)] flex-col items-center gap-2">
      {children}
    </div>
  )
}

/** A line laid over the map, which says what it places or why it places nothing. */
function MapNotice({ children, role }: { children: string; role?: 'status' }) {
  return (
    <p role={role} className="rounded-card border bg-card px-4 py-2 text-center text-sm shadow-card">
      {children}
    </p>
  )
}

function markerOf({ id, name, logo, location }: OrganizationSummary): MapMarker[] {
  return location ? [{ id, label: name, imageUrl: logo?.smallUrl, ...location }] : []
}

function UnlocatedOrganizations({
  organizations,
  count,
  children,
}: {
  organizations: OrganizationSummary[]
  count: number
  children?: ReactNode
}) {
  const { t } = useTranslation()
  const title = useId()

  return (
    <section
      aria-labelledby={title}
      className="space-y-3 rounded-card border bg-card p-4 shadow-card lg:max-h-[60vh] lg:w-72 lg:shrink-0 lg:overflow-y-auto"
    >
      <h2 id={title} className="font-semibold text-sm">
        {t('organizations.map.unlocated', { count })}
      </h2>
      <ul className="space-y-1">
        {organizations.map((organization) => (
          <li key={organization.id}>
            <Link
              to="/organizations/$organizationId"
              params={{ organizationId: organization.id }}
              hash={ADDRESS_SECTION}
              className="flex items-center gap-3 rounded-lg p-2 hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
            >
              <span aria-hidden>
                <OrganizationAvatar
                  id={organization.id}
                  name={organization.name}
                  logoUrl={organization.logo?.smallUrl}
                  className="size-7 rounded-chip"
                />
              </span>
              <span className="flex min-w-0 flex-col">
                <span className="truncate font-medium text-sm">{organization.name}</span>{' '}
                <span className="truncate text-muted-foreground text-xs">
                  {localityOf(organization) || t('organizations.map.noAddress')}
                </span>
              </span>
            </Link>
          </li>
        ))}
      </ul>
      {children}
    </section>
  )
}
