import { useTranslation } from 'react-i18next'
import type { Campaign } from '../queries'
import { CampaignDailyCount } from './campaign-daily-count'
import { CampaignProgress } from './campaign-progress'
import { DailyCapSetting } from './daily-cap-setting'

export function CampaignPace({ campaign }: { campaign: Campaign }) {
  const { t } = useTranslation()

  if (!campaign.startedAt && !campaign._links.setDailyCap) {
    return null
  }

  return (
    <section
      aria-label={t('campaigns.pace')}
      className="flex flex-wrap items-end gap-x-6 gap-y-3 rounded-card border bg-card p-4 shadow-rest"
    >
      {campaign.startedAt && <CampaignProgress campaign={campaign} />}
      {campaign.status === 'started' && <CampaignDailyCount campaign={campaign} />}
      <DailyCapSetting campaign={campaign} />
    </section>
  )
}
