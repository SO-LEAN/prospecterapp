import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { useHolidayCalendar } from '@/shared/hooks/use-holiday-calendar'
import { formatCalendarDay } from '@/shared/lib/format'
import { dayOfIso, isoDayOf } from '@/shared/lib/iso-day'
import { salesDayOf } from '@/shared/lib/sales-calendar'
import { cn } from '@/shared/lib/utils'
import { Button } from '@/shared/ui/button'
import { Popover, PopoverContent, PopoverTrigger } from '@/shared/ui/popover'
import { MonthGrid, THE_DAY_IN_THE_TAB_ORDER } from './month-grid'
import { noteOf } from './sales-day-note'

type Props = {
  id?: string
  'aria-invalid'?: boolean
  'aria-describedby'?: string
  /** "2026-12-21", or empty while no day is chosen. */
  day: string
  onDayChange: (day: string) => void
  className?: string
}

/** The grid opens with the focus on the chosen day, so that the arrows move it at once. */
function focusTheChosenDay(event: Event) {
  event.preventDefault()
  if (event.currentTarget instanceof HTMLElement) {
    event.currentTarget.querySelector<HTMLElement>(THE_DAY_IN_THE_TAB_ORDER)?.focus()
  }
}

/** A day to choose in the sales calendar: weekend days, public holidays and school holidays stand out. */
export function DateField({ day, onDayChange, className, ...control }: Props) {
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

  return (
    <Popover open={open} onOpenChange={openOrClose}>
      <PopoverTrigger asChild>
        <Button
          type="button"
          variant="outline"
          className={cn('h-auto min-h-9 flex-col items-start gap-0 py-1.5 text-left', className)}
          {...control}
        >
          {day ? (
            <strong className="font-semibold">{formatCalendarDay(day)}</strong>
          ) : (
            t('dates.picker.choose')
          )}
          {note && <span className="font-normal text-muted-foreground text-xs">{note}</span>}
        </Button>
      </PopoverTrigger>
      <PopoverContent align="start" className="w-auto" onOpenAutoFocus={focusTheChosenDay}>
        <MonthGrid
          month={month}
          chosen={chosen}
          calendar={calendar}
          onBrowse={setMonth}
          onChoose={(picked) => {
            onDayChange(isoDayOf(picked))
            setOpen(false)
          }}
          onMove={(reached) => {
            onDayChange(isoDayOf(reached))
            setMonth(reached)
          }}
        />
      </PopoverContent>
    </Popover>
  )
}
