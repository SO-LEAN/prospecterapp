import type { TFunction } from 'i18next'
import { useTranslation } from 'react-i18next'
import { formatNearDays, formatWeekdayName } from '@/shared/lib/format'
import { SCHOOL_ZONES } from '@/shared/lib/school-holidays'
import { namesOfZonesOnHoliday } from '@/shared/lib/zones-on-holiday-names'
import { FAMILY_OF_CHANNEL } from '@/shared/ui/event/family'
import { addDays } from '../dates'
import type { WatchLine } from '../watch-list'

const NAMES_LIST = new Intl.ListFormat('fr', { type: 'conjunction' })

type Props = {
  lines: WatchLine[]
  onOpen: (exchangeId: string) => void
}

/**
 * « À surveiller »: what the calendar flags in the shown month and the next, each line led by its day in bold. A line
 * about an exchange opens it.
 */
export function WatchList({ lines, onOpen }: Props) {
  const { t } = useTranslation()

  return (
    <section aria-labelledby="watch-list" className="space-y-1 rounded-lg border bg-muted/40 p-3 text-xs">
      <h2 id="watch-list" className="font-medium text-muted-foreground uppercase tracking-wide">
        {t('calendar.watch.title')}
      </h2>
      {lines.length === 0 ? (
        <p>{t('calendar.watch.nothing')}</p>
      ) : (
        <ul className="space-y-1">
          {lines.map((line) => (
            <li key={keyOf(line)}>
              {line.kind === 'exchange' ? (
                <button
                  type="button"
                  onClick={() => onOpen(line.id)}
                  className="text-left outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                  <Line day={formatNearDays(daysOf(line))} what={whatOf(line, t)} />
                </button>
              ) : (
                <Line day={formatNearDays(daysOf(line))} what={whatOf(line, t)} />
              )}
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}

function Line({ day, what }: { day: string; what: string }) {
  return (
    <>
      <strong className="font-semibold">{day}</strong> {what}
    </>
  )
}

function whatOf(line: WatchLine, t: TFunction): string {
  if (line.kind === 'schoolHolidays') {
    const [holidays, zones] = namesOfZonesOnHoliday(line, t)

    return t('calendar.watch.schoolHolidaysStart', {
      holidays,
      zones: line.zones.length === SCHOOL_ZONES.length ? t('calendar.watch.everyZone') : zones,
    })
  }
  if (line.kind === 'publicHolidays') {
    const count = line.holidays.length

    return line.regional
      ? t('calendar.watch.publicHolidaysInAlsaceMoselle', { count })
      : t('calendar.watch.publicHolidays', {
          count,
          names: NAMES_LIST.format(line.holidays.map((holiday) => t(`dates.publicHolidays.${holiday}`))),
        })
  }

  const exchange = t(`calendar.watch.exchange.${FAMILY_OF_CHANNEL[line.channel]}`)

  return line.holiday
    ? t('calendar.watch.onAPublicHoliday', { exchange, holiday: t(`dates.publicHolidays.${line.holiday}`) })
    : t('calendar.watch.onAWeekend', { exchange, weekday: formatWeekdayName(line.day) })
}

/** The days a line is about: public holidays in a row, or a single day. */
const daysOf = (line: WatchLine) =>
  line.kind === 'publicHolidays' ? line.holidays.map((_, index) => addDays(line.day, index)) : [line.day]

const keyOf = (line: WatchLine) => (line.kind === 'exchange' ? line.id : `${line.kind}-${line.day.getTime()}`)
