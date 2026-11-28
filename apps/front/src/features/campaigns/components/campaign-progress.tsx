import { useTranslation } from 'react-i18next'
import { handledIn } from '../progress'
import type { Campaign } from '../queries'

/**
 * How far a started campaign has gone: a bar of its handled recipients, processed or dismissed, out of all of
 * them, with the figures above it.
 */
export function CampaignProgress({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()
  const counts = { handled: handledIn(campaign), targeted: campaign.targeted }
  const share = (counts.handled / counts.targeted) * 100

  return (
    <div className="grid min-w-48 flex-1 gap-1.5">
      <p className="text-sm">
        <span className="font-semibold tabular-nums">{t('campaigns.progress', counts)}</span>{' '}
        <span className="text-muted-foreground">{t('campaigns.handledOrDismissed')}</span>
      </p>
      <div
        role="progressbar"
        aria-label={t('campaigns.progressBar')}
        aria-valuemin={0}
        aria-valuemax={counts.targeted}
        aria-valuenow={counts.handled}
        aria-valuetext={t('campaigns.progressLabel', counts)}
        className="h-1.5 overflow-hidden rounded-full bg-muted"
      >
        <div
          data-testid="progress-fill"
          className="h-full rounded-full bg-primary"
          style={{ width: `${share}%` }}
        />
      </div>
    </div>
  )
}
