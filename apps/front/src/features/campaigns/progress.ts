import type { Campaign } from './queries'

export const handledIn = (campaign: Pick<Campaign, 'progress'>): number =>
  campaign.progress.processed + campaign.progress.dismissed
