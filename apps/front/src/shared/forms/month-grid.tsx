import { ChevronLeft, ChevronRight } from 'lucide-react'
import { type KeyboardEvent, useEffect, useRef } from 'react'
import { useTranslation } from 'react-i18next'
import { formatFullDay, formatMonthTitle, formatWeekday } from '@/shared/lib/format'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { type SalesDay, salesDayOf, workingDayAfter } from '@/shared/lib/sales-calendar'
import { SCHOOL_ZONES, type SchoolZone } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { SCHOOL_ZONE_TINTS } from '@/shared/ui/school-zone-tints'
import { noteOf } from './sales-day-note'

type Props = {
  /** Any day of the month shown. */
  month: Date
  chosen: Date | null
  calendar: HolidayCalendar
  onChoose: (day: Date) => void
  /** A day reached with the arrows: the choice moves there, and the grid stays open. */
  onMove: (day: Date) => void
  /** Shows another month, without choosing a day. */
  onBrowse: (month: Date) => void
}

/** The one day of the grid that Tab reaches: the chosen day, or else the month's first. */
export const THE_DAY_IN_THE_TAB_ORDER = '[data-day][tabindex="0"]'

const DAYS_IN_A_WEEK = 7
const MONDAY = 1

/** The day each arrow reaches. Left and right skip the days nobody sells on. */
const ARROWS: Record<string, (day: Date, calendar: HolidayCalendar) => Date> = {
  ArrowRight: (day, calendar) => workingDayAfter(day, calendar, 1),
  ArrowLeft: (day, calendar) => workingDayAfter(day, calendar, -1),
}

/** With Shift, the arrows reach the next day or the previous one, whatever it is: no day is out of the keyboard's reach. */
const ARROWS_WITH_SHIFT: Record<string, (day: Date) => Date> = {
  ArrowRight: (day) => daysAfter(day, 1),
  ArrowLeft: (day) => daysAfter(day, -1),
}

const daysAfter = (day: Date, days: number) =>
  new Date(day.getFullYear(), day.getMonth(), day.getDate() + days)

/**
 * A month's days by week, from Monday, each one marked with what it is worth for selling. The chosen day holds the
 * focus, and the arrows move it: alone over the working days, with Shift over every day.
 */
export function MonthGrid({ month, chosen, calendar, onChoose, onMove, onBrowse }: Props) {
  const { t } = useTranslation()
  const weeks = weeksOf(month)
  const grid = useRef<HTMLTableElement>(null)
  const chosenTime = chosen?.getTime()
  const inTheTabOrder =
    chosen?.getMonth() === month.getMonth() && chosen.getFullYear() === month.getFullYear()
      ? chosenTime
      : new Date(month.getFullYear(), month.getMonth(), 1).getTime()

  useEffect(() => {
    if (chosenTime === undefined || !grid.current?.contains(document.activeElement)) return
    grid.current.querySelector<HTMLButtonElement>(`[data-day="${chosenTime}"]`)?.focus()
  }, [chosenTime])

  const move = (event: KeyboardEvent<HTMLTableElement>) => {
    const reach = event.shiftKey ? ARROWS_WITH_SHIFT[event.key] : ARROWS[event.key]
    if (!reach || !chosen) return
    event.preventDefault()
    onMove(reach(chosen, calendar))
  }

  return (
    <div className="space-y-2">
      <div className="flex items-center justify-between gap-2">
        <p className="font-display font-semibold text-sm">{formatMonthTitle(month)}</p>
        <div className="flex">
          <Button
            type="button"
            variant="ghost"
            size="icon-sm"
            aria-label={t('dates.picker.previousMonth')}
            onClick={() => onBrowse(monthsAfter(month, -1))}
          >
            <ChevronLeft aria-hidden />
          </Button>
          <Button
            type="button"
            variant="ghost"
            size="icon-sm"
            aria-label={t('dates.picker.nextMonth')}
            onClick={() => onBrowse(monthsAfter(month, 1))}
          >
            <ChevronRight aria-hidden />
          </Button>
        </div>
      </div>
      <table ref={grid} className="border-separate border-spacing-1" onKeyDown={move}>
        <thead>
          <tr>
            {weeks[0]?.map((day) => (
              <th key={day.getDay()} scope="col" className="font-normal text-muted-foreground text-xs">
                {formatWeekday(day)}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {weeks.map((week) => (
            <tr key={week[0]?.getTime()}>
              {week.map((day) => {
                if (day.getMonth() !== month.getMonth()) return <td key={day.getTime()} />
                const salesDay = salesDayOf(day, calendar)
                const note = noteOf(salesDay, t)
                const holiday = holidayOf(salesDay)

                return (
                  <td key={day.getTime()}>
                    <button
                      type="button"
                      data-day={day.getTime()}
                      tabIndex={day.getTime() === inTheTabOrder ? 0 : -1}
                      aria-label={
                        note
                          ? t('dates.picker.dayWithItsNote', { day: formatFullDay(day), note })
                          : formatFullDay(day)
                      }
                      aria-pressed={chosen?.getTime() === day.getTime()}
                      title={holiday ? t(`dates.publicHolidays.${holiday}`) : undefined}
                      className={cn(
                        'relative size-8 rounded-chip text-sm tabular-nums hover:bg-accent',
                        LOOKS[salesDay.nature],
                        holiday && 'bg-day-holiday-soft text-day-holiday',
                        chosen?.getTime() === day.getTime() &&
                          'bg-primary text-primary-foreground hover:bg-primary',
                      )}
                      onClick={() => onChoose(day)}
                    >
                      {day.getDate()}
                      <ZoneMarks zones={zonesOnHolidayOf(salesDay)} />
                    </button>
                  </td>
                )
              })}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

/** How each kind of day looks. The colour is never alone: its accessible name says what the day is. */
const LOOKS: Record<SalesDay['nature'], string> = {
  workday: '',
  weekend: 'bg-day-weekend text-muted-foreground',
  publicHoliday: '',
  bridge: '',
  schoolHolidays: '',
}

/** A short line in each zone's colour at the foot of a day, for each zone on holiday that day, in the order A, B, C. */
function ZoneMarks({ zones }: { zones: SchoolZone[] }) {
  return (
    <span aria-hidden className="absolute inset-x-0 bottom-0.5 flex justify-center gap-0.5">
      {zones.map((zone) => (
        <span
          key={zone}
          data-zone={zone}
          className={cn('h-0.5 w-1.5 rounded-full', SCHOOL_ZONE_TINTS[zone])}
        />
      ))}
    </span>
  )
}

/** The zones on holiday on a day, in the order A, B, C, even when they spend different holidays. */
const zonesOnHolidayOf = (salesDay: SalesDay): SchoolZone[] =>
  salesDay.nature === 'schoolHolidays'
    ? SCHOOL_ZONES.filter((zone) => salesDay.zonesOnHoliday.some(({ zones }) => zones.includes(zone)))
    : []

const holidayOf = (salesDay: SalesDay) =>
  salesDay.nature === 'weekend' || salesDay.nature === 'publicHoliday' ? salesDay.holiday : null

const monthsAfter = (month: Date, months: number) =>
  new Date(month.getFullYear(), month.getMonth() + months, 1)

/** The weeks that hold a month's days, from the Monday of its first week to the Sunday of its last one. */
function weeksOf(month: Date): Date[][] {
  const year = month.getFullYear()
  const daysBeforeTheFirst =
    (new Date(year, month.getMonth(), 1).getDay() - MONDAY + DAYS_IN_A_WEEK) % DAYS_IN_A_WEEK
  const daysInTheMonth = new Date(year, month.getMonth() + 1, 0).getDate()
  const weekCount = Math.ceil((daysBeforeTheFirst + daysInTheMonth) / DAYS_IN_A_WEEK)

  return Array.from({ length: weekCount }, (_, week) =>
    Array.from(
      { length: DAYS_IN_A_WEEK },
      (_, weekday) =>
        new Date(year, month.getMonth(), 1 - daysBeforeTheFirst + week * DAYS_IN_A_WEEK + weekday),
    ),
  )
}
