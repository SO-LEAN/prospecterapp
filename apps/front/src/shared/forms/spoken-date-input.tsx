import { type KeyboardEvent, useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatCalendarDay } from '@/shared/lib/format'
import { isoDayOf } from '@/shared/lib/iso-day'
import { readSpokenDate, type SpokenDate } from '@/shared/lib/spoken-date'
import { cn } from '@/shared/lib/utils'
import { Input } from '@/shared/ui/input'

type Props = {
  /** Whether the time typed counts: a field without a time keeps the day alone. */
  withTime: boolean
  /** Whether the moment has already passed: « jeudi » is then the last Thursday, and a later moment is refused. */
  past: boolean
  onRead: (said: SpokenDate) => void
}

/** A day alone is later when it starts after today. A day with a time is later when that moment comes after now. */
const isLater = ({ day, time }: SpokenDate, now: Date) =>
  time ? new Date(`${day}T${time}`) > now : day > isoDayOf(now)

/**
 * A date typed as it is said, « jeu 10h » or « dans 2 sem ». What it reads shows under it, and Enter chooses it. For a
 * past moment, a later one is shown as refused, and Enter leaves it.
 */
export function SpokenDateInput({ withTime, past, onRead }: Props) {
  const { t } = useTranslation()
  const [text, setText] = useState('')
  const reading = useId()
  const now = new Date()
  const said = readSpokenDate(text, now, past ? 'past' : 'future')
  const kept = said && (withTime ? said : { ...said, time: null })
  const refused = past && kept !== null && isLater(kept, now)
  const moment = kept ? formatCalendarDay(kept.day, now, kept.time) : ''

  const chooseOnEnter = (event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key !== 'Enter' || !kept || refused) return
    onRead(kept)
    setText('')
  }

  return (
    <div className="space-y-1">
      <Input
        aria-label={t('dates.picker.type')}
        aria-describedby={reading}
        placeholder={t('dates.picker.typeExamples')}
        value={text}
        onChange={(event) => setText(event.target.value)}
        onKeyDown={chooseOnEnter}
      />
      <p
        id={reading}
        className={cn('min-h-4 text-xs', kept && !refused ? 'font-semibold' : 'text-destructive')}
      >
        {kept && !refused && moment}
        {kept && refused && t('dates.picker.inTheFuture', { moment })}
        {text.trim() && !kept && t('dates.picker.notUnderstood')}
      </p>
    </div>
  )
}
