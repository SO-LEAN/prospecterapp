import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useSalesCalendar } from '@/shared/hooks/use-sales-calendar'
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
  /** A sentence names its token, such as « Moment : mar. 17 nov. · 16h00 ». A form's field takes its label's. */
  'aria-label'?: string
  'aria-invalid'?: boolean
  'aria-describedby'?: string
  /** "2026-12-21", or empty while no day is chosen. */
  day: string
  onDayChange: (day: string) => void
  /** Without it, the field chooses a day alone. */
  time?: TimeChoice
  offersToday?: boolean
  /**
   * No shortcut leads to a later day, no banner proposes another day, and no slot is struck for an overlap: none of
   * them means anything once the date has passed.
   */
  past?: boolean
  look?: 'field' | 'token'
  className?: string
}

type TimeChoice = {
  /** "10:00", or empty while no time is chosen. */
  value: string
  onChange: (time: string) => void
  /** The duration is a quarter hour when left out. */
  durationInMinutes?: number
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

/** A warning on a day nobody sells on never refuses it. */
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
  const [open, setOpen] = useState(false)
  const chosen = day ? dayOfIso(day) : null
  const [month, setMonth] = useState(chosen ?? new Date())
  const calendar = useSalesCalendar(month)
  const note = chosen ? noteOf(salesDayOf(chosen, calendar), t) : null
  const openOrClose = (opening: boolean) => {
    if (opening) setMonth(chosen ?? new Date())
    setOpen(opening)
  }
  const choose = (picked: Date) => {
    onDayChange(isoDayOf(picked))
    setMonth(picked)
    if (!time) setOpen(false)
  }
  /** The slots stay open to change the time. */
  const chooseAShortcut = (picked: Date) => {
    choose(picked)
    if (time && !time.optional) time.onChange(SHORTCUT_TIME)
  }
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
