import type { TFunction } from 'i18next'
import { TriangleAlert } from 'lucide-react'
import { useId } from 'react'
import { useTranslation } from 'react-i18next'
import { noteOf } from '@/shared/forms/sales-day-note'
import {
  formatFullDay,
  formatMonthName,
  formatNearDay,
  formatWeekday,
  formatWeekNumber,
  formatWorkweek,
} from '@/shared/lib/format'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { type SalesDay, salesDayOf } from '@/shared/lib/sales-calendar'
import {
  nextSlowSpellIn,
  type SalesWeek,
  type SlowSpell,
  salesWeeksFrom,
  type Verdict,
} from '@/shared/lib/sales-weeks'
import { type SchoolZone, schoolHolidaysOn, zonesOnHoliday } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import { listOfZones, namesOfZonesOnHoliday } from '@/shared/lib/zones-on-holiday-names'
import { usePreferences } from '@/shared/stores/preferences'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/shared/ui/card'

type Props = {
  today: Date
  /** The public holidays of my account's region. */
  calendar: HolidayCalendar
}

/**
 * « Climat de vente »: the eight weeks from the current one, each judged full, slow or a restart, so that the member
 * places their follow-ups before the slow weeks. It reads the school holidays of the zones the member chose. It is computed in the browser and asks nothing of the API.
 */
export function SalesClimate({ today, calendar }: Props) {
  const { t } = useTranslation()
  const title = useId()
  const schoolZones = usePreferences((state) => state.schoolZones)
  const weeks = salesWeeksFrom(today, calendar, schoolZones)
  const spell = nextSlowSpellIn(weeks, calendar, schoolZones)

  return (
    <Card role="region" aria-labelledby={title}>
      <CardHeader>
        <CardTitle id={title}>{t('dashboard.climate.title')}</CardTitle>
        <CardDescription>{scopeOf(calendar, schoolZones, t)}</CardDescription>
      </CardHeader>
      <CardContent className="space-y-3">
        <ol
          aria-label={t('dashboard.climate.weeks')}
          className="grid grid-cols-4 gap-x-2 gap-y-2 sm:grid-cols-8"
        >
          {weeks.map((week, index) => (
            <WeekTile
              key={week.monday.getTime()}
              week={week}
              calendar={calendar}
              zones={schoolZones}
              current={index === 0}
            />
          ))}
        </ol>
        {spell ? (
          <NextSlowSpell spell={spell} />
        ) : (
          <p className="text-muted-foreground text-sm">{t('dashboard.climate.noSlowWeek')}</p>
        )}
      </CardContent>
    </Card>
  )
}

/** « 8 semaines · fériés nationaux et vacances scolaires de la zone B »: the public holidays and the zones it reads. */
function scopeOf(calendar: HolidayCalendar, zones: readonly SchoolZone[], t: TFunction): string {
  const scope = t(`dashboard.climate.scope.${calendar}`)
  if (zones.length === 0) return scope

  return t('dashboard.climate.scopeAndSchoolHolidays', {
    scope,
    count: zones.length,
    zones: listOfZones(zones),
  })
}

function NextSlowSpell({ spell }: { spell: SlowSpell }) {
  const { t } = useTranslation()

  return (
    <p className="flex items-start gap-2 rounded-row bg-muted p-3 text-sm">
      <TriangleAlert aria-hidden className="mt-0.5 size-4 shrink-0 text-warning" />
      <span>
        {asSentences([
          t('dashboard.climate.nextSlow.week', {
            week: formatWeekNumber(spell.week.monday),
            away: t('dashboard.climate.weeksAway', { count: spell.weeksAway }),
          }),
          t('dashboard.climate.nextSlow.followUps', {
            month: formatMonthName(spell.week.monday),
            before: formatNearDay(spell.lastWorkingDayBefore),
          }),
          t('dashboard.climate.nextSlow.restart', { restart: formatNearDay(spell.restart) }),
        ])}
      </span>
    </p>
  )
}

/** Ends each part with a full stop, unless the part already ends with one, as « ven. 18 déc. » does. */
const asSentences = (parts: string[]) =>
  parts.map((part) => (part.endsWith('.') ? part : `${part}.`)).join(' ')

/**
 * A week's number, dates, weekdays, zones, working days and verdict, each on a row that every week shares (a subgrid).
 * Dates that wrap onto two lines move the rows below them in every week, so the weeks stay aligned.
 */
const ON_THE_ROWS_OF_THE_WEEKS = 'row-span-6 grid grid-rows-subgrid'

type WeekTileProps = {
  week: SalesWeek
  calendar: HolidayCalendar
  zones: readonly SchoolZone[]
  current: boolean
}

function WeekTile({ week, calendar, zones, current }: WeekTileProps) {
  const { t } = useTranslation()
  const number = formatWeekNumber(week.monday)
  const range = formatWorkweek(week.monday, week.weekdays.at(-1) ?? week.monday)
  const workingDays = t('dashboard.climate.workingDays', { count: week.workingDays })
  const verdict = t(`dashboard.climate.verdicts.${week.verdict}`)
  const label = t('dashboard.climate.week', { number, range, workingDays, verdict })
  const onHoliday = zonesOnHolidayOf(week, t)

  return (
    <li
      aria-label={
        onHoliday ? t('dashboard.climate.weekAndZonesOnHoliday', { week: label, onHoliday }) : label
      }
      aria-current={current ? 'date' : undefined}
      className={cn(
        ON_THE_ROWS_OF_THE_WEEKS,
        'gap-y-1 rounded-row border p-2',
        week.verdict === 'slow' && 'bg-muted',
        current && 'border-primary',
      )}
    >
      <span aria-hidden className="font-semibold text-sm tabular-nums">
        {number}
      </span>
      <span aria-hidden className="text-muted-foreground text-xs tabular-nums">
        {range}
      </span>
      <span aria-hidden className="flex gap-0.5">
        {week.weekdays.map((day) => (
          <Weekday key={day.getTime()} day={day} calendar={calendar} zones={zones} />
        ))}
      </span>
      <span aria-hidden className="flex flex-col gap-0.5">
        {zones.map((zone) => (
          <ZoneRow key={zone} zone={zone} weekdays={week.weekdays} />
        ))}
      </span>
      <span aria-hidden className="text-muted-foreground text-xs">
        {workingDays}
      </span>
      <span
        aria-hidden
        title={onHoliday ?? undefined}
        className="flex items-center gap-1.5 font-medium text-xs"
      >
        <span className={cn('size-2 shrink-0 rounded-full', VERDICT_DOTS[week.verdict])} />
        {verdict}
      </span>
    </li>
  )
}

/** « zone A en vacances », « zones A et B en vacances »: the zones on holiday every weekday, or none. */
const zonesOnHolidayOf = ({ zonesOnHolidayAllWeek: zones }: SalesWeek, t: TFunction): string | null =>
  zones.length === 0
    ? null
    : t('dashboard.climate.zonesOnHoliday', {
        count: zones.length,
        zones: listOfZones(zones),
      })

/**
 * A weekday's initial, coloured by what it is worth for selling, which its title says in words. The school holidays of
 * the zones shown are named in its title too: the zones' rows below the weekdays draw them.
 */
function Weekday({
  day,
  calendar,
  zones,
}: {
  day: Date
  calendar: HolidayCalendar
  zones: readonly SchoolZone[]
}) {
  const { t } = useTranslation()
  const salesDay = withoutSchoolHolidays(salesDayOf(day, calendar))
  const note = noteOf(salesDay, t)
  const holidays = zonesOnHoliday(day, zones).map((onHoliday) =>
    namesOfZonesOnHoliday(onHoliday, t).join(', '),
  )

  return (
    <span
      title={[formatFullDay(day), ...(note ? [note] : []), ...holidays].join(', ')}
      className={cn(
        'flex h-5 flex-1 items-center justify-center rounded-chip text-[10px]',
        LOOKS[salesDay.nature],
      )}
    >
      {formatWeekday(day).charAt(0).toUpperCase()}
    </span>
  )
}

/** Each zone's tint, as the calendar's bands and legend draw it. */
const ZONE_TINTS: Record<SchoolZone, string> = { A: 'bg-zone-a', B: 'bg-zone-b', C: 'bg-zone-c' }

/** A zone's letter, then a segment for each weekday, in the zone's tint when the zone is on holiday that day. */
function ZoneRow({ zone, weekdays }: { zone: SchoolZone; weekdays: Date[] }) {
  return (
    <span data-slot="school-zone" className="flex items-center gap-0.5">
      <span className="w-2.5 shrink-0 font-medium text-[9px] text-muted-foreground leading-none">{zone}</span>
      {weekdays.map((day) => {
        const onHoliday = schoolHolidaysOn(day, zone) !== null
        return (
          <span
            key={day.getTime()}
            data-on-holiday={onHoliday}
            className={cn('h-1.5 flex-1 rounded-full', onHoliday ? ZONE_TINTS[zone] : 'bg-secondary')}
          />
        )
      })}
    </span>
  )
}

/** A day as it is worth for selling, its school holidays left to the zones' rows. */
const withoutSchoolHolidays = (salesDay: SalesDay): SalesDay =>
  salesDay.nature === 'schoolHolidays' ? { nature: 'workday' } : salesDay

/** How each kind of weekday looks, as in the sales date picker, and a public holiday hatched as in the calendar. */
const LOOKS: Record<SalesDay['nature'], string> = {
  workday: 'bg-secondary',
  weekend: 'bg-day-weekend weekend-hatching text-muted-foreground',
  publicHoliday: 'bg-day-holiday-soft holiday-hatching text-day-holiday',
  bridge: 'border border-dashed border-day-holiday',
  schoolHolidays: 'bg-secondary',
}

/** The dot beside a verdict. Its word always says the verdict too. */
const VERDICT_DOTS: Record<Verdict, string> = {
  full: 'bg-success',
  slow: 'bg-destructive',
  restart: 'bg-primary',
}
