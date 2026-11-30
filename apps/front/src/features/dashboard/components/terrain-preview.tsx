import { Link } from '@tanstack/react-router'
import { MapIcon } from 'lucide-react'
import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { formatNumber } from '@/shared/lib/format'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Card, CardAction, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'
import type { DashboardMarker, DashboardStats } from '../queries'
import { metropolitanRegionOf, type RegionCode } from '../regions'
import { type Dot, FranceSketch } from './france-sketch'

type Props = { markers: DashboardMarker[]; stats: DashboardStats }

/**
 * « Terrain »: a small preview of where my organizations stand, by region, and how many are not located. It shows
 * Reporting's figures, and places the markers the dashboard serves on a sketch of France.
 */
export function TerrainPreview({ markers, stats }: Props) {
  const { t } = useTranslation()
  const title = useId()
  const {
    activeOrganizations,
    locatedOrganizations,
    unlocatedOrganizations: unlocated,
    leadingRegions: leading,
    otherLocatedOrganizations: others,
  } = stats

  return (
    <Card role="region" aria-labelledby={title}>
      <CardHeader>
        <CardTitle id={title}>{t('dashboard.terrain.title')}</CardTitle>
        <CardDescription>
          {t('dashboard.terrain.placed', {
            located: formatNumber(locatedOrganizations),
            active: formatNumber(activeOrganizations),
          })}
        </CardDescription>
        <CardAction>
          <Button variant="outline" size="sm" asChild>
            <Link to="/organizations" search={{ view: 'map' }}>
              <MapIcon aria-hidden /> {t('dashboard.terrain.openTheMap')}
            </Link>
          </Button>
        </CardAction>
      </CardHeader>
      <CardContent className="flex items-center gap-4">
        <FranceSketch
          dots={dotsOf(
            markers,
            leading.map(({ code }) => code),
          )}
          className="w-28 shrink-0 sm:w-32"
        />
        <ul aria-label={t('dashboard.terrain.byRegion')} className="space-y-1.5 text-sm">
          {leading.map(({ code, name, organizations }, index) => (
            <Line key={code} count={organizations} dot={LEADING_TONES[index]?.dot}>
              {name}
            </Line>
          ))}
          {others > 0 && (
            <Line count={others} dot={OTHERS_TONE.dot}>
              {t('dashboard.terrain.otherRegions', { count: others })}
            </Line>
          )}
          {unlocated > 0 && (
            <Line count={unlocated} dot="bg-muted-foreground/40">
              {t('dashboard.terrain.unlocated', { count: unlocated })}
            </Line>
          )}
        </ul>
      </CardContent>
    </Card>
  )
}

type Tone = { dot: string; fill: string }

/** The leading regions' tones, the largest region first, shared by the list and the sketch. */
const LEADING_TONES: Tone[] = [
  { dot: 'bg-chart-1', fill: 'fill-chart-1' },
  { dot: 'bg-chart-2', fill: 'fill-chart-2' },
  { dot: 'bg-chart-3', fill: 'fill-chart-3' },
]
const OTHERS_TONE: Tone = { dot: 'bg-chart-4', fill: 'fill-chart-4' }

/**
 * A dot for each marker in a region of metropolitan France, in its region's tone when it leads, in the others' tone
 * otherwise. A marker overseas or abroad gets none.
 */
function dotsOf(markers: DashboardMarker[], leading: RegionCode[]): Dot[] {
  return markers.flatMap(({ id, location, ...place }) => {
    const region = metropolitanRegionOf(place)
    if (!location || !region) return []
    const tone = LEADING_TONES[leading.indexOf(region)] ?? OTHERS_TONE

    return [{ key: id, ...location, className: tone.fill }]
  })
}

function Line({ count, dot, children }: { count: number; dot?: string; children: string }) {
  return (
    <li className="flex items-center gap-2">
      <span aria-hidden className={cn('size-2 shrink-0 rounded-full', dot)} />
      <span className="font-semibold tabular-nums">{formatNumber(count)}</span> {children}
    </li>
  )
}
