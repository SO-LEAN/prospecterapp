import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import { LEGEND, type LegendEntry } from '../legend'

/** Each entry's dot, in its family's tint or the to-dos' amber. */
const DOTS: Record<LegendEntry, string> = {
  meeting: 'bg-event-meeting',
  video: 'bg-event-video',
  call: 'bg-event-call',
  toDo: 'bg-event-todo',
  written: 'bg-event-written',
}

type Props = {
  hidden: readonly LegendEntry[]
  onFilter: (hidden: LegendEntry[]) => void
}

/** The calendar's legend: each family of exchanges and the to-dos, by its tint. Pressing one hides it or shows it again. */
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
      {LEGEND.map((entry) => {
        const shown = !hidden.includes(entry)
        return (
          <button
            key={entry}
            type="button"
            aria-pressed={shown}
            onClick={() => onFilter(toggled(entry))}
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
      })}
    </fieldset>
  )
}
