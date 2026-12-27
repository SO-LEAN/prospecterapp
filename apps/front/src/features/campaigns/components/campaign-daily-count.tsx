import { useTranslation } from 'react-i18next'
import { cn } from '@/shared/lib/utils'
import type { Campaign } from '../queries'

/** The cap is a guard that the member may go beyond, so a count beyond it only warns. */
export function CampaignDailyCount({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const cap = campaign.dailyCap ?? null
  const processed = campaign.processedToday ?? null

  if (cap === null || processed === null) {
    return null
  }

  return (
    <span className={cn('text-sm tabular-nums', processed > cap && 'text-warning')}>
      {t('campaigns.dailyCap.today', { processed, cap })}
    </span>
  )
}
