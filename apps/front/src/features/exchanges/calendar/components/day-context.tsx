import type { TFunction } from 'i18next'
import { Flag } from 'lucide-react'
import { useTranslation } from 'react-i18next'
import { formatFullDay } from '@/shared/lib/format'
import type { SchoolZone } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import type { DayContext, SchoolHolidaysBand, ZonesOnHoliday } from '../days'

/** "mercredi 11 novembre 2026, férié, Armistice 1918": a day, then what its background shows, its school holidays by zone. */
export function useDescribeDay(): (day: Date, context: DayContext) => string {
  const { t } = useTranslation()

  return (day, { weekend, holiday, schoolHolidays }) =>
    [
      formatFullDay(day),
      ...(weekend ? [t('calendar.dayContext.weekend')] : []),
      ...(holiday ? [t('calendar.dayContext.holiday'), ...namesOf(holiday, t)] : []),
      ...schoolHolidays.map((band) => namesOfTheBand(band, t).join(', ')),
    ].join(', ')
}

/** "vacances de Noël" and "zone B", "vacances d’hiver" and "zones A et C". */
const namesOfTheBand = ({ holidays, zones }: ZonesOnHoliday, t: TFunction) => [
  t(`calendar.dayContext.schoolHolidays.${holidays}`),
  zonesOf(zones, t),
]

const ZONES_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

/** "zone B", "zones A, B et C". */
const zonesOf = (zones: SchoolZone[], t: TFunction) =>
  t('calendar.dayContext.zones', { count: zones.length, zones: ZONES_LIST.format(zones) })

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
 * The school holidays of the zones shown, as sand bands at the foot of a day's box, one for each holidays. A band
 * names its holidays and its zones where it starts, on one line that runs over the next days. The class offsets the
 * box's padding.
 */
export function SchoolHolidaysBands({
  bands,
  className,
}: {
  bands: SchoolHolidaysBand[]
  className: string
}) {
  const { t } = useTranslation()

  return (
    bands.length > 0 && (
      <span aria-hidden className={cn('mt-auto flex flex-col self-stretch', className)}>
        {bands.map((band) => (
          <span
            key={band.holidays}
            data-slot="school-holidays"
            className="relative z-10 block h-4 whitespace-nowrap border-day-vacation border-t bg-day-vacation-soft px-1 text-[10px] text-foreground leading-[15px]"
          >
            {band.named && capitalized(namesOfTheBand(band, t).join(' · '))}
          </span>
        ))}
      </span>
    )
  )
}

const capitalized = (text: string) => text.charAt(0).toUpperCase() + text.slice(1)
