import { queryOptions } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import { queryKeys } from '@/shared/api/keys'
import { readRecord } from '@/shared/api/records'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'

export type Campaign = components['schemas']['CampaignResource']
export type CampaignList = components['schemas']['CampaignListResource']
export type CampaignInput = components['schemas']['CampaignInput']
export type CampaignMessage = components['schemas']['CampaignMessageResource']
export type Channel = Campaign['channel']
export type MessageMode = Campaign['messageMode']
export type TargetedContact = components['schemas']['ContactInListResource']
export type RecipientList = components['schemas']['RecipientListResource']
export type Recipient = components['schemas']['RecipientResource']

/** Every campaign of the team, each with its target count (ADR 0144). */
export const campaignsQuery = () => api.queryOptions('get', '/api/campaigns')

/**
 * Read through my account's template, on the reader's clock: its recipients processed today follow it. No result gave
 * its address (ADR 0251).
 */
export const campaignQuery = (campaignId: string) => {
  const values = { id: campaignId, timeZone: readerTimeZone() }

  return queryOptions({
    queryKey: [
      ...queryKeys.campaign,
      { params: { path: { id: campaignId }, query: { timeZone: values.timeZone } } },
    ] as const,
    queryFn: (reading) => readRecord('campaign', values, reading),
  })
}

/** Every recipient that a frozen campaign keeps, 500 at most. */
export const campaignRecipientsQuery = (campaignId: string) =>
  api.queryOptions('get', '/api/campaigns/{id}/recipients', { params: { path: { id: campaignId } } })

/** The saved campaign message, which the API renders for one contact. The front never renders it. */
export const campaignMessageQuery = (campaignId: string, contactId: string) =>
  api.queryOptions('get', '/api/campaigns/{id}/messages/{contactId}', {
    params: { path: { id: campaignId, contactId } },
  })

export const campaignKeys = {
  list: ['get', '/api/campaigns'],
  messages: ['get', '/api/campaigns/{id}/messages/{contactId}'],
  recipients: ['get', '/api/campaigns/{id}/recipients'],
} as const
