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
import { type SalesCalendar, type SalesDay, salesDayOf } from '@/shared/lib/sales-calendar'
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
import { SCHOOL_ZONE_TINTS } from '@/shared/ui/school-zone-tints'

type Props = {
  today: Date
  calendar: SalesCalendar
}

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

function scopeOf(calendar: SalesCalendar, zones: readonly SchoolZone[], t: TFunction): string {
  const scope = t(`dashboard.climate.scope.${calendar.region}`)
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

/** An abbreviated date, such as « ven. 18 déc. », already ends with a full stop. */
const asSentences = (parts: string[]) =>
  parts.map((part) => (part.endsWith('.') ? part : `${part}.`)).join(' ')

/** Dates that wrap onto two lines move the rows below them in every week, so the weeks stay aligned. */
const ON_THE_ROWS_OF_THE_WEEKS = 'row-span-6 grid grid-rows-subgrid'

type WeekTileProps = {
  week: SalesWeek
  calendar: SalesCalendar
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
          <ZoneRow key={zone} zone={zone} weekdays={week.weekdays} calendar={calendar} />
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

const zonesOnHolidayOf = ({ zonesOnHolidayAllWeek: zones }: SalesWeek, t: TFunction): string | null =>
  zones.length === 0
    ? null
    : t('dashboard.climate.zonesOnHoliday', {
        count: zones.length,
        zones: listOfZones(zones),
      })

function Weekday({
  day,
  calendar,
  zones,
}: {
  day: Date
  calendar: SalesCalendar
  zones: readonly SchoolZone[]
}) {
  const { t } = useTranslation()
  const salesDay = withoutSchoolHolidays(salesDayOf(day, calendar))
  const note = noteOf(salesDay, t)
  const holidays = zonesOnHoliday(day, zones, calendar).map((onHoliday) =>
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

function ZoneRow({
  zone,
  weekdays,
  calendar,
}: {
  zone: SchoolZone
  weekdays: Date[]
  calendar: SalesCalendar
}) {
  return (
    <span data-slot="school-zone" className="flex items-center gap-0.5">
      <span className="w-2.5 shrink-0 font-medium text-[9px] text-muted-foreground leading-none">{zone}</span>
      {weekdays.map((day) => {
        const onHoliday = schoolHolidaysOn(day, zone, calendar) !== null
        return (
          <span
            key={day.getTime()}
            data-on-holiday={onHoliday}
            className={cn('h-1.5 flex-1 rounded-full', onHoliday ? SCHOOL_ZONE_TINTS[zone] : 'bg-secondary')}
          />
        )
      })}
    </span>
  )
}

/** The zones' rows draw the school holidays. */
const withoutSchoolHolidays = (salesDay: SalesDay): SalesDay =>
  salesDay.nature === 'schoolHolidays' ? { nature: 'workday' } : salesDay

const LOOKS: Record<SalesDay['nature'], string> = {
  workday: 'bg-secondary',
  weekend: 'bg-day-weekend weekend-hatching text-muted-foreground',
  publicHoliday: 'bg-day-holiday-soft holiday-hatching text-day-holiday',
  bridge: 'border border-dashed border-day-holiday',
  schoolHolidays: 'bg-secondary',
}

const VERDICT_DOTS: Record<Verdict, string> = {
  full: 'bg-success',
  slow: 'bg-destructive',
  restart: 'bg-primary',
}
