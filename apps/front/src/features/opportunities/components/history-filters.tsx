import { useTranslation } from 'react-i18next'
import { DateField } from '@/shared/forms/date-field'
import { Button } from '@/shared/ui/button'
import type { HistoryFilters as Filters, Outcome } from '../queries'

type Props = {
  filters: Filters
  onChange: (filters: Filters) => void
}

const OUTCOMES: (Outcome | undefined)[] = [undefined, 'won', 'lost']

/** What the history keeps: every closed opportunity, the won ones or the lost ones, and those closed in a period. */
export function HistoryFilters({ filters, onChange }: Props) {
  const { t } = useTranslation()

  return (
    <div className="flex flex-wrap items-end gap-4">
      <fieldset className="flex gap-1">
        <legend className="sr-only">{t('pipeline.history.outcome')}</legend>
        {OUTCOMES.map((outcome) => (
          <Button
            key={outcome ?? 'all'}
            type="button"
            size="sm"
            variant={filters.outcome === outcome ? 'secondary' : 'ghost'}
            aria-pressed={filters.outcome === outcome}
            onClick={() => onChange({ ...filters, outcome })}
          >
            {t(`pipeline.history.outcomes.${outcome ?? 'all'}`)}
          </Button>
        ))}
      </fieldset>
      <fieldset className="flex flex-wrap items-center gap-2 text-sm">
        <legend className="sr-only">{t('pipeline.history.period')}</legend>
        <span>{t('pipeline.history.from')}</span>
        <DateField
          aria-label={t('pipeline.history.from')}
          past
          day={filters.from ?? ''}
          onDayChange={(from) => onChange({ ...filters, from })}
        />
        <span>{t('pipeline.history.to')}</span>
        <DateField
          aria-label={t('pipeline.history.to')}
          past
          day={filters.to ?? ''}
          onDayChange={(to) => onChange({ ...filters, to })}
        />
        {(filters.from || filters.to) && (
          <Button
            type="button"
            size="sm"
            variant="ghost"
            onClick={() => onChange({ ...filters, from: undefined, to: undefined })}
          >
            {t('pipeline.history.wholePeriod')}
          </Button>
        )}
      </fieldset>
    </div>
  )
}
