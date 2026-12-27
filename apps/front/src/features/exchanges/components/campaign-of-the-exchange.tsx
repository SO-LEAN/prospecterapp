import { Link } from '@tanstack/react-router'
import type { TFunction } from 'i18next'
import { useTranslation } from 'react-i18next'
import type { components } from '@/shared/api/schema'
import { CampaignMarker } from '@/shared/ui/event/markers'

type Campaign = components['schemas']['CampaignOfExchangeResource']
type Props = { campaign: Campaign; linked: boolean }

/** The campaign's current name comes from Campaigns (ADR 0145). */
export function CampaignOfTheExchange({ campaign, linked }: Props) {
  const marker = <CampaignMarker name={campaign.name} />

  return linked && campaign.name ? (
    <Link
      to="/campaigns/$campaignId"
      params={{ campaignId: campaign.id }}
      className="inline-flex rounded-full outline-none hover:opacity-90 focus-visible:ring-[3px] focus-visible:ring-ring/50"
    >
      {marker}
    </Link>
  ) : (
    marker
  )
}

/** The link sits above the button that covers the line. */
export function CampaignOfTheLine({ campaign, linked }: Props) {
  const { t } = useTranslation()
  const named = campaignInTheLine(campaign, t)

  return linked && campaign.name ? (
    <Link
      to="/campaigns/$campaignId"
      params={{ campaignId: campaign.id }}
      className="relative z-10 rounded-sm outline-none hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50"
    >
      {named}
    </Link>
  ) : (
    named
  )
}

export const campaignInTheLine = (campaign: Pick<Campaign, 'name'>, t: TFunction): string =>
  campaign.name ? t('exchanges.line.campaign', { name: campaign.name }) : t('events.markers.campaignErased')
