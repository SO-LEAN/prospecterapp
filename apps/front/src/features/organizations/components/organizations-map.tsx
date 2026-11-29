import { Link } from '@tanstack/react-router'
import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { GeoMap, type MapMarker } from '@/shared/ui/map/geo-map'
import { localityOf } from '../locality'
import type { OrganizationSummary } from '../queries'
import { ADDRESS_SECTION } from '../sections'
import { OrganizationAvatar } from './organization-avatar'
import { OrganizationPreview } from './organization-preview'

type Props = {
  organizations: OrganizationSummary[]
  /** Whether the organizations are what a search found, or only the list's first ones. */
  searched: boolean
}

/**
 * The organizations the search found: the located ones on the map, the others beside it. Without a search, the map
 * places none and invites the member to search. A marker opens the organization's quick look. An unlocated
 * organization leads to its address section, to complete its address.
 */
export function OrganizationsMap({ organizations, searched }: Props) {
  const { t } = useTranslation()
  const unlocated = organizations.filter((organization) => !organization.location)
  const markers = searched ? organizations.flatMap(markerOf) : []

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
        {!searched && <MapNotice>{t('organizations.map.searchToPlace')}</MapNotice>}
        {searched && markers.length === 0 && <MapNotice>{t('organizations.map.noneLocated')}</MapNotice>}
      </div>
      {unlocated.length > 0 && <UnlocatedOrganizations organizations={unlocated} />}
    </div>
  )
}

/** A line laid over the map, which says why it places no marker. */
function MapNotice({ children }: { children: string }) {
  return (
    <p className="-translate-x-1/2 pointer-events-none absolute top-4 left-1/2 z-10 w-max max-w-[calc(100%-2rem)] rounded-card border bg-card px-4 py-2 text-center text-sm shadow-card">
      {children}
    </p>
  )
}

function markerOf({ id, name, logo, location }: OrganizationSummary): MapMarker[] {
  return location ? [{ id, label: name, imageUrl: logo?.smallUrl, ...location }] : []
}

function UnlocatedOrganizations({ organizations }: { organizations: OrganizationSummary[] }) {
  const { t } = useTranslation()
  const title = useId()

  return (
    <section
      aria-labelledby={title}
      className="space-y-3 rounded-card border bg-card p-4 shadow-card lg:max-h-[60vh] lg:w-72 lg:shrink-0 lg:overflow-y-auto"
    >
      <h2 id={title} className="font-semibold text-sm">
        {t('organizations.map.unlocated', { count: organizations.length })}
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
    </section>
  )
}
