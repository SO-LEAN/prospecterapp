import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useHolidayCalendar } from '@/shared/hooks/use-holiday-calendar'
import { dateShortcuts } from '@/shared/lib/date-shortcuts'
import { formatCalendarDay } from '@/shared/lib/format'
import { dayOfIso, isoDayOf } from '@/shared/lib/iso-day'
import { salesDayOf } from '@/shared/lib/sales-calendar'
import type { SpokenDate } from '@/shared/lib/spoken-date'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { DateShortcutList } from './date-shortcut-list'
import { MonthGrid, THE_DAY_IN_THE_TAB_ORDER } from './month-grid'
import { NonWorkingDayWarning } from './non-working-day-warning'
import { noteOf } from './sales-day-note'
import { SpokenDateInput } from './spoken-date-input'
import { TimeSlotsList } from './time-slots-list'

type Props = {
  id?: string
  /** The name a sentence gives its token: « Moment : mar. 17 nov. · 16h00 ». A form's field takes its label's. */
  'aria-label'?: string
  'aria-invalid'?: boolean
  'aria-describedby'?: string
  /** "2026-12-21", or empty while no day is chosen. */
  day: string
  onDayChange: (day: string) => void
  /** The time on that day, chosen among its quarter hours. Without it, the field chooses a day alone. */
  time?: TimeChoice
  /** Whether « Aujourd'hui » comes first among the shortcuts, as for a to-do. */
  offersToday?: boolean
  /**
   * Whether the moment has already passed, as a logged exchange's has. Its day keeps its mark. No shortcut leads to a
   * later day, no banner proposes another day, and no slot is struck for an overlap: none of them means anything once
   * the moment has passed.
   */
  past?: boolean
  /** A form's field, or a word of a sentence that looks like its other tokens. */
  look?: 'field' | 'token'
  className?: string
}

type TimeChoice = {
  /** "10:00", or empty while no time is chosen. */
  value: string
  onChange: (time: string) => void
  /** How long the exchange being placed lasts. A quarter hour when left out. */
  durationInMinutes?: number
  /** Whether the day may go without a time. */
  optional?: boolean
}

const QUARTER_HOUR = 15
const SHORTCUT_TIME = '09:00'

/** The grid opens with the focus on the chosen day, so that the arrows move it at once. */
function focusTheChosenDay(event: Event) {
  event.preventDefault()
  if (event.currentTarget instanceof HTMLElement) {
    event.currentTarget.querySelector<HTMLElement>(THE_DAY_IN_THE_TAB_ORDER)?.focus()
  }
}

/**
 * A day to choose in the sales calendar: weekend days, public holidays and school holidays stand out. A moment chosen on
 * one of them gets a warning, which never refuses it.
 */
export function DateField({
  day,
  onDayChange,
  time,
  offersToday = false,
  past = false,
  look = 'field',
  className,
  ...control
}: Props) {
  const { t } = useTranslation()
  const calendar = useHolidayCalendar()
  const [open, setOpen] = useState(false)
  const chosen = day ? dayOfIso(day) : null
  const [month, setMonth] = useState(chosen ?? new Date())
  const note = chosen ? noteOf(salesDayOf(chosen, calendar), t) : null
  const openOrClose = (opening: boolean) => {
    if (opening) setMonth(chosen ?? new Date())
    setOpen(opening)
  }
  /** A day chosen closes the picker, unless its time remains to choose. */
  const choose = (picked: Date) => {
    onDayChange(isoDayOf(picked))
    setMonth(picked)
    if (!time) setOpen(false)
  }
  /** A shortcut's day starts at 9:00 when a time is required, and the slots stay open to change it. */
  const chooseAShortcut = (picked: Date) => {
    choose(picked)
    if (time && !time.optional) time.onChange(SHORTCUT_TIME)
  }
  /** A typed date with a time sets both, and closes the picker. */
  const chooseWhatWasSaid = (said: SpokenDate) => {
    choose(dayOfIso(said.day))
    if (time && said.time) {
      time.onChange(said.time)
      setOpen(false)
    }
  }

  return (
    <div className="grid gap-2">
      <Popover open={open} onOpenChange={openOrClose}>
        <PopoverTrigger asChild>
          <Button
            type="button"
            variant={look === 'token' ? 'secondary' : 'outline'}
            className={cn('h-auto min-h-9 flex-col items-start gap-0 py-1.5 text-left', className)}
            {...control}
          >
            {day ? (
              <strong className="font-semibold">{formatCalendarDay(day, new Date(), time?.value)}</strong>
            ) : (
              t('dates.picker.choose')
            )}
            {note && <span className="font-normal text-muted-foreground text-xs">{note}</span>}
          </Button>
        </PopoverTrigger>
        <PopoverContent
          align="start"
          className="flex max-h-(--radix-popover-content-available-height) w-auto gap-4 overflow-y-auto"
          onOpenAutoFocus={focusTheChosenDay}
        >
          <div className="flex max-w-72 flex-col gap-3">
            <SpokenDateInput withTime={Boolean(time)} past={past} onRead={chooseWhatWasSaid} />
            {!past && (
              <DateShortcutList
                shortcuts={dateShortcuts({ offersToday })}
                calendar={calendar}
                onChoose={chooseAShortcut}
              />
            )}
            <MonthGrid
              month={month}
              chosen={chosen}
              calendar={calendar}
              onBrowse={setMonth}
              onChoose={choose}
              onMove={(reached) => {
                onDayChange(isoDayOf(reached))
                setMonth(reached)
              }}
            />
          </div>
          {time && day && (
            <TimeSlotsList
              day={day}
              chosen={time.value}
              durationInMinutes={time.durationInMinutes ?? QUARTER_HOUR}
              optional={time.optional ?? false}
              marksOverlaps={!past}
              onChoose={(chosenTime) => {
                time.onChange(chosenTime)
                setOpen(false)
              }}
            />
          )}
        </PopoverContent>
      </Popover>
      {time && chosen && !past && (
        <NonWorkingDayWarning
          day={chosen}
          calendar={calendar}
          onChoose={(instead) => onDayChange(isoDayOf(instead))}
        />
      )}
    </div>
  )
}
