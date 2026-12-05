import type { TFunction } from 'i18next'
import { Flag } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { formatFullDay } from '@/shared/lib/format'
import type { SchoolZone } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import { namesOfZonesOnHoliday } from '@/shared/lib/zones-on-holiday-names'
import type { DayContext, ZoneBand } from '../days'

/** "mercredi 11 novembre 2026, férié, Armistice 1918": a day, then what its background shows, its school holidays by zone. */
export function useDescribeDay(): (day: Date, context: DayContext) => string {
  const { t } = useTranslation()

  return (day, { weekend, holiday, schoolHolidays }) =>
    [
      formatFullDay(day),
      ...(weekend ? [t('calendar.dayContext.weekend')] : []),
      ...(holiday ? [t('calendar.dayContext.holiday'), ...namesOf(holiday, t)] : []),
      ...schoolHolidays.map((band) => namesOfZonesOnHoliday(band, t).join(', ')),
    ].join(', ')
}

type Holiday = NonNullable<DayContext['holiday']>

/** "Saint-Étienne", "Alsace-Moselle": a public holiday's name, and the region that alone keeps it. */
const namesOf = ({ name, regional }: Holiday, t: TFunction) => [
  t(`dates.publicHolidays.${name}`),
  ...(regional ? [t('calendar.dayContext.regional')] : []),
]

/**
 * The background of a day's box: a public holiday's, even on a weekend day, hatched as a weekend day's is. It never
 * carries an event on its own.
 */
export function backgroundOf({ weekend, holiday }: DayContext): string {
  if (holiday) return 'bg-day-holiday-soft holiday-hatching'

  return weekend ? 'bg-day-weekend weekend-hatching' : ''
}

/**
 * A public holiday's flag and name, then its region on a line of its own when only Alsace-Moselle keeps it. A narrow
 * column wraps them, and the tooltip holds them whole.
 */
export function HolidayName({ holiday }: { holiday: Holiday }) {
  const { t } = useTranslation()
  const names = namesOf(holiday, t)

  return (
    <span
      aria-hidden
      title={names.join(' · ')}
      className="flex min-w-0 max-w-full items-start gap-1 text-[11px] text-day-holiday leading-tight"
    >
      <Flag className="mt-px size-3 shrink-0" />
      <span className="flex min-w-0 flex-col">
        {names.map((name) => (
          <span key={name} className="line-clamp-2">
            {name}
          </span>
        ))}
      </span>
    </span>
  )
}

/**
 * The school holidays of the zones shown, as bands at the foot of a day's box, one row for each zone, in its colour.
 * A zone at school leaves its row empty. A band is inset and rounded on its zone's first and last day of holidays. It
 * names its holidays and its zone where it starts, on one line that runs over the next days' bands, above them. The
 * class offsets the box's padding.
 */
export function SchoolHolidaysBands({ bands, className }: { bands: (ZoneBand | null)[]; className: string }) {
  return (
    bands.length > 0 && (
      <span aria-hidden className={cn('mt-auto flex flex-col self-stretch', className)}>
        {bands.map((band, row) =>
          band ? (
            <ZoneBandOfTheDay key={band.zone} band={band} />
          ) : (
            // biome-ignore lint/suspicious/noArrayIndexKey: a gap is the row of a zone at school, and holds nothing else
            <span key={row} data-slot="school-holidays-gap" className="block h-4" />
          ),
        )}
      </span>
    )
  )
}

/** Each zone's band: its edge in the zone's tint, on the zone's soft background. */
export const ZONE_LOOKS: Record<SchoolZone, string> = {
  A: 'border-zone-a bg-zone-a-soft',
  B: 'border-zone-b bg-zone-b-soft',
  C: 'border-zone-c bg-zone-c-soft',
}

/** "Vacances d’hiver · zone A": a zone's band on a day, named where it starts. */
function ZoneBandOfTheDay({ band }: { band: ZoneBand }) {
  const { t } = useTranslation()
  const names = namesOfZonesOnHoliday({ holidays: band.holidays, zones: [band.zone] }, t)

  return (
    <span
      data-slot="school-holidays"
      className={cn(
        'block h-4 whitespace-nowrap border-t px-1 text-[10px] text-foreground leading-[15px]',
        ZONE_LOOKS[band.zone],
        band.starts && 'ms-1 rounded-s-sm border-s-2',
        band.ends && 'me-1 rounded-e-sm border-e-2',
      )}
    >
      {band.named && <span className="relative z-10">{capitalized(names.join(' · '))}</span>}
    </span>
  )
}

const capitalized = (text: string) => text.charAt(0).toUpperCase() + text.slice(1)
