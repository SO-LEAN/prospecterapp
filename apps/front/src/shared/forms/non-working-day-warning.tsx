import type { TFunction } from 'i18next'
import { TriangleAlert } from 'lucide-react'
import { useState } from 'react'
import { useTranslation } from 'react-i18next'
import { capitalized, formatDay, formatWeekdayName } from '@/shared/lib/format'
import { type WarningReason, warningOn } from '@/shared/lib/non-working-day-warning'
import type { HolidayCalendar } from '@/shared/lib/public-holidays'
import { nameOfSchoolHolidays } from '@/shared/lib/zones-on-holiday-names'
import { Button } from '@/shared/ui/button'

type Props = {
  day: Date
  calendar: HolidayCalendar
  onChoose: (day: Date) => void
}

/**
 * A banner under a day chosen on a weekend, a public holiday or in the school holidays. It says why, and proposes the
 * working day before, the one after, or to keep the day: it never refuses it.
 */
export function NonWorkingDayWarning({ day, calendar, onChoose }: Props) {
  const { t } = useTranslation()
  const [kept, setKept] = useState<number | null>(null)
  const warning = kept === day.getTime() ? null : warningOn(day, calendar)
  if (!warning) return null

  const now = new Date()

  return (
    <div
      role="status"
      className="grid gap-2 rounded-md border border-day-holiday bg-day-holiday-soft px-3 py-2 text-sm"
    >
      <p className="flex items-start gap-2">
        <TriangleAlert aria-hidden className="mt-0.5 size-4 shrink-0 text-day-holiday" />
        <span>{textOf(warning.reason, day, t)}</span>
      </p>
      <div className="flex flex-wrap gap-1">
        {[warning.before, warning.after].map((instead) => (
          <Button
            key={instead.getTime()}
            type="button"
            size="sm"
            variant="outline"
            onClick={() => onChoose(instead)}
          >
            {formatDay(instead, now)}
          </Button>
        ))}
        <Button type="button" size="sm" variant="ghost" onClick={() => setKept(day.getTime())}>
          {t('dates.warning.keep')}
        </Button>
      </div>
    </div>
  )
}

function textOf(reason: WarningReason, day: Date, t: TFunction): string {
  switch (reason.about) {
    case 'publicHoliday':
      return t(reason.regional ? 'dates.warning.regionalHoliday' : 'dates.warning.publicHoliday', {
        holiday: t(`dates.publicHolidays.${reason.holiday}`),
      })
    case 'schoolHolidays':
      return capitalized(nameOfSchoolHolidays(reason.zonesOnHoliday, t))
    case 'weekend':
      return t('dates.warning.weekend', { weekday: formatWeekdayName(day) })
  }
}
