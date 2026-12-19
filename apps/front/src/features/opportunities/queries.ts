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
/** An opportunity of an organization's or a contact's list, with the IT services company that brings it, if any. */
export type ListedOpportunity = components['schemas']['ListedOpportunityResource']
type Party = components['schemas']['DealPartyResource']
type Interlocutor = components['schemas']['OpportunityInterlocutorResource']

/** An organization's name in Prospecting now. One no longer prospected has none. */
export const partyName = (party: Party, t: TFunction) => party.name ?? t('pipeline.noLongerFollowed')

export const personName = (person: Interlocutor) =>
  [person.name.firstName, person.name.lastName].filter(Boolean).join(' ')

/** The prefix of the pipeline's queries: the first slice of each stage, and the slices after it. */
export const PIPELINE = ['get', '/api/pipeline'] as const

/**
 * My account's open opportunities, by stage. The API counts and sums each stage, and counts the days each opportunity
 * spent in its stage on my clock: the screen only shows them. `after` continues a stage after the opportunity it names.
 */
export const pipelineQuery = (after?: string) =>
  api.queryOptions('get', '/api/pipeline', { params: { query: { timeZone: readerTimeZone(), after } } })

/** An opportunity of my account: its deal, its engagement, its timeline, and what can be done with it. */
export const opportunityQuery = (id: string) =>
  api.queryOptions('get', '/api/opportunities/{id}', { params: { path: { id } } })

export const OPPORTUNITY = ['get', '/api/opportunities/{id}'] as const

/** An organization's opportunities, open and closed: those it deals in, and those an IT services company brings it. */
export const organizationOpportunitiesQuery = (id: string) =>
  api.queryOptions('get', '/api/organizations/{id}/opportunities', { params: { path: { id } } })

/** The opportunities that name the contact as their interlocutor, open and closed. */
export const contactOpportunitiesQuery = (id: string) =>
  api.queryOptions('get', '/api/contacts/{id}/opportunities', { params: { path: { id } } })

/** The prefixes of the organizations' and the contacts' lists of opportunities. */
export const OPPORTUNITY_LISTS = [
  ['get', '/api/organizations/{id}/opportunities'],
  ['get', '/api/contacts/{id}/opportunities'],
] as const

/** The prefix of the history's queries, whatever their filters. */
export const OPPORTUNITY_HISTORY = ['get', '/api/opportunities/closed'] as const

export type OpportunityHistory = components['schemas']['OpportunityHistoryResource']
export type Outcome = NonNullable<Opportunity['outcome']>

/** What the history keeps: the won or the lost ones, closed from a day to a day. */
export type HistoryFilters = { outcome?: Outcome; from?: string; to?: string }

/**
 * My account's closed opportunities, the last closed first. The API reads the period's days on my clock. `after`
 * continues the history after the opportunity it names.
 */
export const opportunityHistoryQuery = (filters: HistoryFilters, after?: string) =>
  api.queryOptions('get', '/api/opportunities/closed', {
    params: { query: { ...filters, timeZone: readerTimeZone(), after } },
  })
