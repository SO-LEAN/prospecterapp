import { useTranslation } from 'react-i18next'
import { useBusyOn } from '@/shared/api/busy'
import { formatCalendarDay, formatClockTime } from '@/shared/lib/format'
import { isTaken, quarterHoursOfADay } from '@/shared/lib/time-slots'
import { cn } from '@/shared/lib/utils'

type Props = {
  /** "2026-11-26" */
  day: string
  chosen: string
  /** How long the exchange being placed lasts: a slot is taken when that much time overlaps a planned exchange. */
  durationInMinutes: number
  /** Offers first to leave the day without a time, chosen as an empty time. */
  optional: boolean
  /** Whether a slot that overlaps a planned exchange is struck through. */
  marksOverlaps: boolean
  onChoose: (time: string) => void
}

/**
 * A day's quarter hours, the working hours first. Where overlaps are marked, those that overlap an exchange I planned
 * are struck through, and stay choosable: the overlap is a warning, never a refusal.
 */
export function TimeSlotsList({ day, chosen, durationInMinutes, optional, marksOverlaps, onChoose }: Props) {
  const { t } = useTranslation()
  const busy = useBusyOn(marksOverlaps ? day : '') ?? []

  return (
    <ul
      aria-label={t('dates.picker.slotsOf', { day: formatCalendarDay(day) })}
      className="max-h-72 w-28 space-y-1 overflow-y-auto pr-1"
    >
      {optional && (
        <li>
          <button
            type="button"
            aria-pressed={chosen === ''}
            className={cn(SLOT, chosen === '' && CHOSEN)}
            onClick={() => onChoose('')}
          >
            {t('dates.picker.noTime')}
          </button>
        </li>
      )}
      {quarterHoursOfADay().map((time) => {
        const hour = formatClockTime(time)
        const taken = isTaken({ day, time, durationInMinutes }, busy)

        return (
          <li key={time}>
            <button
              type="button"
              aria-label={taken ? t('dates.picker.taken', { hour }) : hour}
              aria-pressed={time === chosen}
              className={cn(
                SLOT,
                taken && 'bg-muted text-muted-foreground line-through',
                time === chosen && CHOSEN,
              )}
              onClick={() => onChoose(time)}
            >
              {hour}
            </button>
          </li>
        )
      })}
    </ul>
  )
}

const SLOT = 'w-full rounded-chip border px-2 py-1 text-center text-sm tabular-nums hover:bg-accent'
const CHOSEN = 'border-primary bg-primary text-primary-foreground no-underline hover:bg-primary'
