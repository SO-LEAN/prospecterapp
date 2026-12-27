import { useTranslation } from 'react-i18next'

export function CampaignEnded() {
  const { t } = useTranslation()

  return (
    <p role="status" className="rounded-md border p-3 font-medium text-sm">
      {t('campaigns.run.ended')}
    </p>
  )
}
