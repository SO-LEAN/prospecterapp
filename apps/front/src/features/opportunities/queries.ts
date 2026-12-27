import type { TFunction } from 'i18next'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { readerTimeZone } from '@/shared/lib/time-zone'

export type Pipeline = components['schemas']['PipelineResource']
export type ExchangeOpportunity = components['schemas']['ExchangeOpportunityResource']
export type PipelineStage = Pipeline['stages'][number]
export type PipelineOpportunity = PipelineStage['opportunities'][number]
export type Stage = PipelineStage['stage']
export type Opportunity = components['schemas']['OpportunityResource']
export type ListedOpportunity = components['schemas']['ListedOpportunityResource']
type Party = components['schemas']['DealPartyResource']
type Interlocutor = components['schemas']['OpportunityInterlocutorResource']

export const partyName = (party: Party, t: TFunction) => party.name ?? t('pipeline.noLongerFollowed')

export const personName = (person: Interlocutor) =>
  [person.name.firstName, person.name.lastName].filter(Boolean).join(' ')

export const PIPELINE = ['get', '/api/pipeline'] as const

export const pipelineQuery = (after?: string) =>
  api.queryOptions('get', '/api/pipeline', { params: { query: { timeZone: readerTimeZone(), after } } })

export const opportunityQuery = (id: string) =>
  api.queryOptions('get', '/api/opportunities/{id}', { params: { path: { id } } })

export const OPPORTUNITY = ['get', '/api/opportunities/{id}'] as const

export const organizationOpportunitiesQuery = (id: string) =>
  api.queryOptions('get', '/api/organizations/{id}/opportunities', { params: { path: { id } } })

export const contactOpportunitiesQuery = (id: string) =>
  api.queryOptions('get', '/api/contacts/{id}/opportunities', { params: { path: { id } } })

export const OPPORTUNITY_LISTS = [
  ['get', '/api/organizations/{id}/opportunities'],
  ['get', '/api/contacts/{id}/opportunities'],
] as const

export const OPPORTUNITY_HISTORY = ['get', '/api/opportunities/closed'] as const

export type OpportunityHistory = components['schemas']['OpportunityHistoryResource']
export type Outcome = NonNullable<Opportunity['outcome']>

export type HistoryFilters = { outcome?: Outcome; from?: string; to?: string }

export const opportunityHistoryQuery = (filters: HistoryFilters, after?: string) =>
  api.queryOptions('get', '/api/opportunities/closed', {
    params: { query: { ...filters, timeZone: readerTimeZone(), after } },
  })
