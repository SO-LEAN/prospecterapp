import type { TFunction } from 'i18next'
import { useTranslation } from 'react-i18next'
import { type DateShortcut, type ResolvedShortcut, resolvedShortcut } from '@/shared/lib/date-shortcuts'
import { formatDay } from '@/shared/lib/format'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { salesDayOf } from '@/shared/lib/sales-calendar'
import { Button } from '@/shared/ui/button'
import { noteOf } from './sales-day-note'

type Props = {
  shortcuts: DateShortcut[]
  calendar: HolidayCalendar
  onChoose: (day: Date) => void
}

/**
 * The picker's shortcuts, each with the day it proposes. A shortcut that reaches a weekend day or a public holiday
 * says so, and proposes the first working day after it.
 */
export function DateShortcutList({ shortcuts, calendar, onChoose }: Props) {
  const { t } = useTranslation()
  const now = new Date()

  return (
    <fieldset className="flex flex-wrap gap-1">
      <legend className="sr-only">{t('dates.picker.shortcuts')}</legend>
      {shortcuts.map((shortcut) => {
        const resolved = resolvedShortcut(shortcut, now, calendar)
        const shift = shiftOf(resolved, now, calendar, t)

        return (
          <Button
            key={shortcut}
            type="button"
            size="sm"
            variant="outline"
            className="h-auto gap-1.5 py-1"
            title={shift?.why}
            onClick={() => onChoose(resolved.proposed)}
          >
            {t(`dates.picker.shortcut.${shortcut}`)}
            <span className="font-normal text-muted-foreground text-xs">
              {shift?.days ?? formatDay(resolved.proposed, now)}
            </span>
          </Button>
        )
      })}
    </fieldset>
  )
}

/** "ven. 25 déc. → lun. 28 déc." and "ven. 25 déc. : Noël" for a shortcut moved to a working day, else nothing. */
function shiftOf(
  { reached, proposed }: ResolvedShortcut,
  now: Date,
  calendar: HolidayCalendar,
  t: TFunction,
) {
  const note = noteOf(salesDayOf(reached, calendar), t)
  if (reached.getTime() === proposed.getTime() || !note) return null

  return {
    days: t('dates.picker.shifted', { reached: formatDay(reached, now), proposed: formatDay(proposed, now) }),
    why: t('dates.picker.shiftedBecause', { day: formatDay(reached, now), note }),
  }
}
