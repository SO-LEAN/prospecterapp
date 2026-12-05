import { useTranslation } from 'react-i18next'
import type { SchoolZone } from '@/shared/lib/school-holidays'
import { cn } from '@/shared/lib/utils'
import { EventPill } from '@/shared/ui/event/event-pill'
import type { ExchangeStatus } from '@/shared/ui/event/status-mark'
import { CONTEXT, EVENTS, type LegendEntry } from '../legend'
import { ZONE_LOOKS } from './day-context'

/** Each entry's dot: its family's tint, the to-dos' amber, or the colour of the days' context. */
const DOTS: Record<LegendEntry, string> = {
  meeting: 'bg-event-meeting',
  video: 'bg-event-video',
  call: 'bg-event-call',
  toDo: 'bg-event-todo',
  written: 'bg-event-written',
  holidays: 'bg-day-holiday',
  schoolHolidays: 'bg-day-vacation',
}

type Props = {
  hidden: readonly LegendEntry[]
  onFilter: (hidden: LegendEntry[]) => void
}

/**
 * The calendar's legend: each family of exchanges and the to-dos, by its tint, then the public holidays and the school
 * holidays. Pressing one hides it or shows it again.
 */
export function CalendarLegend({ hidden, onFilter }: Props) {
  const { t } = useTranslation()
  const toggled = (entry: LegendEntry) =>
    hidden.includes(entry) ? hidden.filter((other) => other !== entry) : [...hidden, entry]

  return (
    <fieldset className="flex flex-wrap items-center gap-1">
      <legend className="sr-only">{t('calendar.legend.label')}</legend>
      <span aria-hidden className="me-1 font-medium text-muted-foreground text-xs uppercase tracking-wide">
        {t('calendar.legend.label')}
      </span>
      {EVENTS.map((entry) => (
        <Entry
          key={entry}
          entry={entry}
          shown={!hidden.includes(entry)}
          onPress={() => onFilter(toggled(entry))}
        />
      ))}
      <span aria-hidden className="mx-1 h-4 w-px bg-border" />
      {CONTEXT.map((entry) => (
        <Entry
          key={entry}
          entry={entry}
          shown={!hidden.includes(entry)}
          onPress={() => onFilter(toggled(entry))}
        />
      ))}
    </fieldset>
  )
}

type EntryProps = { entry: LegendEntry; shown: boolean; onPress: () => void }

/** A legend entry: its dot and its name, struck through and grey while hidden. */
function Entry({ entry, shown, onPress }: EntryProps) {
  const { t } = useTranslation()

  return (
    <button
      type="button"
      aria-pressed={shown}
      onClick={onPress}
      className={cn(
        'inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-xs outline-none hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50',
        !shown && 'text-muted-foreground line-through',
      )}
    >
      <span
        aria-hidden
        className={cn('size-2 rounded-full', shown ? DOTS[entry] : 'bg-muted-foreground/40')}
      />
      {t(`calendar.legend.${entry}`)}
    </button>
  )
}

/** Each school holiday zone the member chose, by a swatch of its band, so that each colour names its zone. */
export function ZoneKey({ zones }: { zones: readonly SchoolZone[] }) {
  const { t } = useTranslation()

  return (
    zones.length > 0 && (
      <ul aria-label={t('calendar.legend.zones')} className="flex flex-wrap items-center gap-2">
        {zones.map((zone) => (
          <li key={zone} className="inline-flex items-center gap-1.5 text-xs">
            <span aria-hidden className={cn('h-2 w-3 rounded-sm border-t-2', ZONE_LOOKS[zone])} />
            {t('calendar.legend.zone', { zone })}
          </li>
        ))}
      </ul>
    )
  )
}

const STATUSES: ExchangeStatus[] = ['planned', 'done', 'missed', 'cancelled']

/** What each status's material says, on a meeting's tint: to come solid, done soft, missed hatched, cancelled dashed. */
export function StatusKey() {
  const { t } = useTranslation()

  return (
    <ul aria-label={t('calendar.legend.statuses')} className="flex flex-wrap items-center gap-1">
      {STATUSES.map((status) => (
        <li key={status}>
          <EventPill channel="meeting" status={status}>
            <span aria-hidden>{t(`events.statuses.${status}`)}</span>
          </EventPill>
        </li>
      ))}
    </ul>
  )
}
