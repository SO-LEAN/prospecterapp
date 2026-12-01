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
import { cn } from '@/shared/lib/utils'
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
        <CardDescription>{t(`dashboard.climate.scope.${calendar}`)}</CardDescription>
      </CardHeader>
      <CardContent className="space-y-3">
        <ol aria-label={t('dashboard.climate.weeks')} className="grid grid-cols-4 gap-2 sm:grid-cols-8">
          {weeks.map((week, index) => (
            <WeekTile key={week.monday.getTime()} week={week} calendar={calendar} current={index === 0} />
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

type WeekTileProps = { week: SalesWeek; calendar: HolidayCalendar; current: boolean }

function WeekTile({ week, calendar, current }: WeekTileProps) {
  const { t } = useTranslation()
  const number = formatWeekNumber(week.monday)
  const range = formatWorkweek(week.monday, week.weekdays.at(-1) ?? week.monday)
  const workingDays = t('dashboard.climate.workingDays', { count: week.workingDays })
  const verdict = t(`dashboard.climate.verdicts.${week.verdict}`)

  return (
    <li
      aria-label={t('dashboard.climate.week', { number, range, workingDays, verdict })}
      aria-current={current ? 'date' : undefined}
      className={cn(
        'flex flex-col gap-1 rounded-row border p-2',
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
          <Weekday key={day.getTime()} day={day} calendar={calendar} />
        ))}
      </span>
      <span aria-hidden className="text-muted-foreground text-xs">
        {workingDays}
      </span>
      <span aria-hidden className="flex items-center gap-1.5 font-medium text-xs">
        <span className={cn('size-2 shrink-0 rounded-full', VERDICT_DOTS[week.verdict])} />
        {verdict}
      </span>
    </li>
  )
}

/** A weekday's initial, coloured by what it is worth for selling, which its title says in words. */
function Weekday({ day, calendar }: { day: Date; calendar: HolidayCalendar }) {
  const { t } = useTranslation()
  const salesDay = salesDayOf(day, calendar)
  const note = noteOf(salesDay, t)

  return (
    <span
      title={note ? t('dates.picker.dayWithItsNote', { day: formatFullDay(day), note }) : formatFullDay(day)}
      className={cn(
        'flex h-5 flex-1 items-center justify-center rounded-chip text-[10px]',
        LOOKS[salesDay.nature],
      )}
    >
      {formatWeekday(day).charAt(0).toUpperCase()}
    </span>
  )
}

/** How each kind of weekday looks, as in the sales date picker. */
const LOOKS: Record<SalesDay['nature'], string> = {
  workday: 'bg-secondary',
  weekend: 'bg-day-weekend text-muted-foreground',
  publicHoliday: 'bg-day-holiday-soft text-day-holiday',
  bridge: 'border border-dashed border-day-holiday',
  schoolHolidays: 'bg-day-vacation-soft underline decoration-2 decoration-day-vacation underline-offset-2',
}

/** The dot beside a verdict. Its word always says the verdict too. */
const VERDICT_DOTS: Record<Verdict, string> = {
  full: 'bg-success',
  slow: 'bg-destructive',
  restart: 'bg-primary',
}
