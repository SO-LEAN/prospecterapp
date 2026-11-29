import { type KeyboardEvent, useId, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatCalendarDay } from '@/shared/lib/format'
import { readSpokenDate, type SpokenDate } from '@/shared/lib/spoken-date'
import { cn } from '@/shared/lib/utils'
import { Input } from '@/shared/ui/input'

type Props = {
  /** Whether the time typed counts: a field without a time keeps the day alone. */
  withTime: boolean
  onRead: (said: SpokenDate) => void
}

/** A date typed as it is said, « jeu 10h » or « dans 2 sem ». What it reads shows under it, and Enter chooses it. */
export function SpokenDateInput({ withTime, onRead }: Props) {
  const { t } = useTranslation()
  const [text, setText] = useState('')
  const reading = useId()
  const said = readSpokenDate(text, new Date())
  const kept = said && (withTime ? said : { ...said, time: null })

  const chooseOnEnter = (event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key !== 'Enter' || !kept) return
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
      <p id={reading} className={cn('min-h-4 text-xs', kept ? 'font-semibold' : 'text-destructive')}>
        {kept && formatCalendarDay(kept.day, new Date(), kept.time)}
        {text.trim() && !kept && t('dates.picker.notUnderstood')}
      </p>
    </div>
  )
}
