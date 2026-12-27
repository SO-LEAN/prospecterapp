import { infiniteQueryOptions, queryOptions, useInfiniteQuery, useQuery } from '@tanstack/react-query'
import { api, fetchClient } from '@/shared/api/client'
import { queryKeys } from '@/shared/api/keys'
import type { components } from '@/shared/api/schema'
import { dataOf, nextSliceOf } from '@/shared/api/slices'
import { pauseBeforeReadingAgain } from './awaited-push'
import type { ProspectPlace } from './prospect-holidays'

export type Timeline = components['schemas']['TimelineResource']
export type Exchange = components['schemas']['ExchangeResource']
/** Only an AI sends these (ADR 0166). */
type ReferenceOfAnAi = 'messageId' | 'linkedInConversation'
export type ExchangeInput = Omit<components['schemas']['ExchangeInput'], ReferenceOfAnAi>
export const NOTED_BY_HAND: Pick<components['schemas']['ExchangeInput'], ReferenceOfAnAi> = {
  messageId: null,
  linkedInConversation: null,
}
export type PlannedExchangeInput = components['schemas']['PlannedExchangeInput']
export type OrganizationPlannedExchangeInput = components['schemas']['OrganizationPlannedExchangeInput']
export type PlannedExchanges = components['schemas']['PlannedExchangesResource']
export type OrganizationExchangeInput = Omit<
  components['schemas']['OrganizationExchangeInput'],
  'exchange'
> & {
  exchange: ExchangeInput
}
export type Attachment = components['schemas']['AttachmentResource']
export type OrganizationTimeline = components['schemas']['OrganizationTimelineResource']
export type OrganizationExchange = components['schemas']['OrganizationExchangeResource']
export type Interlocutor = OrganizationExchange['interlocutor']
export type ContactPresence = NonNullable<Interlocutor['presence']>
type Correction = components['schemas']['CorrectionInput']
export type ExchangeFacts = Omit<Correction, 'redacted'> & Partial<Pick<Correction, 'redacted'>>
export type ExchangeDetail = components['schemas']['ExchangeDetailResource']
export type GoogleSync = components['schemas']['ExchangeSyncResource']
export type Connections = components['schemas']['ConnectionsResource']
export type TextCorrection = components['schemas']['TextCorrectionInput']
export type Report = components['schemas']['ReportInput']
export type Moment = components['schemas']['MomentInput']
export type Canceller = NonNullable<components['schemas']['CancellationInput']['canceller']>
export type VenueCorrection = components['schemas']['VenueCorrectionInput']
export type Channel = Exchange['channel']
export type Direction = Exchange['direction']

export const CHANNELS = [
  'call',
  'sms',
  'email',
  'linkedIn',
  'malt',
  'meeting',
  'videoCall',
  'other',
] as const satisfies readonly Channel[]
export const PLANNED_CHANNELS = ['call', 'meeting', 'videoCall'] as const satisfies readonly Channel[]

export type PlannedChannel = (typeof PLANNED_CHANNELS)[number]

export const isAgreedUpon = (channel: Channel | undefined): channel is PlannedChannel =>
  PLANNED_CHANNELS.some((planned) => planned === channel)
export const DIRECTIONS = ['inbound', 'outbound'] as const satisfies readonly Direction[]

export type DirectionWords = 'message' | 'call' | 'encounter'

export const directionWordsOf = (channel: Channel | undefined): DirectionWords => {
  if (channel === 'call') return 'call'
  return isAgreedUpon(channel) ? 'encounter' : 'message'
}

/** The most recent first (ADR 0049, 0074). */
export const timelineQuery = (contactId: string) =>
  infiniteQueryOptions({
    queryKey: [...timelineKeys.ofContacts, { params: { path: { id: contactId } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/contacts/{id}/exchanges', {
          params: { path: { id: contactId }, query: { after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

export const organizationTimelineQuery = (organizationId: string) =>
  infiniteQueryOptions({
    queryKey: [
      'get',
      '/api/organizations/{id}/exchanges',
      { params: { path: { id: organizationId } } },
      'slices',
    ],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/organizations/{id}/exchanges', {
          params: { path: { id: organizationId }, query: { after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

export const exchangesToRedactQuery = (organizationId: string) =>
  infiniteQueryOptions({
    queryKey: [...timelineKeys.toRedact, { params: { path: { id: organizationId } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/organizations/{id}/exchanges-to-redact', {
          params: { path: { id: organizationId }, query: { after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

/** The soonest first. */
export const upcomingQuery = (contactId: string) =>
  infiniteQueryOptions({
    queryKey: [...timelineKeys.upcomingOfContacts, { params: { path: { id: contactId } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/contacts/{id}/upcoming-exchanges', {
          params: { path: { id: contactId }, query: { after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

/** The soonest first. */
export const organizationUpcomingQuery = (organizationId: string) =>
  infiniteQueryOptions({
    queryKey: [
      ...timelineKeys.upcomingOfOrganizations,
      { params: { path: { id: organizationId } } },
      'slices',
    ],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/organizations/{id}/upcoming-exchanges', {
          params: { path: { id: organizationId }, query: { after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

export const overlappingQuery = (startsAt: string, durationInMinutes: number) =>
  api.queryOptions('get', '/api/me/planned-exchanges', { params: { query: { startsAt, durationInMinutes } } })

/** An exchange logged on one card shows in the other cards' timelines. */
export const timelineKeys = {
  ofContacts: ['get', '/api/contacts/{id}/exchanges'],
  ofOrganizations: queryKeys.organizationTimelines,
  toRedact: queryKeys.exchangesToRedact,
  upcomingOfContacts: ['get', '/api/contacts/{id}/upcoming-exchanges'],
  upcomingOfOrganizations: queryKeys.organizationUpcomingExchanges,
  myPlanned: ['get', '/api/me/planned-exchanges'],
  myCalendar: queryKeys.myCalendar,
  myDay: queryKeys.myDay,
  toProcess: queryKeys.exchangesToProcess,
} as const

export const googleSyncKey = ['get', '/api/exchanges/{id}/google-sync'] as const

/** Read again a few times while the exchange awaits its push (ADR 0137). */
export const googleSyncQuery = (id: string) =>
  queryOptions({
    ...api.queryOptions('get', '/api/exchanges/{id}/google-sync', { params: { path: { id } } }),
    refetchInterval: (query) =>
      pauseBeforeReadingAgain(awaitsItsPush(query.state.data), query.state.dataUpdateCount),
  })

/** A push awaiting my reconnection brings nothing until I act. */
const awaitsItsPush = (sync: GoogleSync | undefined) =>
  sync?.sync?.state === 'pending' && sync.sync.reason === null

/** Read again a few times while it awaits the link that its calendar creates (ADR 0137). */
export const exchangeQuery = (id: string) =>
  queryOptions({
    ...api.queryOptions('get', '/api/exchanges/{id}', { params: { path: { id } } }),
    refetchInterval: (query) =>
      pauseBeforeReadingAgain(query.state.data?.linkAwaited ?? false, query.state.dataUpdateCount),
  })

/** The banner's query, read from its cache: a form never asks for it again. */
export const myConnectionsQuery = () => ({
  ...api.queryOptions('get', '/api/me/connections'),
  enabled: false,
})

export const isGoogleConnected = (connections: Connections | undefined) =>
  connections?.connections.some(({ provider, state }) => provider === 'google' && state === 'connected') ??
  false

export const meetingPlaceQuery = (contactId: string) =>
  api.queryOptions('get', '/api/contacts/{id}/meeting-place', { params: { path: { id: contactId } } })

export const organizationsOfContactQuery = (contactId: string) =>
  api.queryOptions('get', '/api/contacts/{id}/organizations', { params: { path: { id: contactId } } })

const organizationQuery = (organizationId: string) =>
  api.queryOptions('get', '/api/organizations/{id}', { params: { path: { id: organizationId } } })

export function useProspectPlaces({ kind, id }: Pick<Interlocutor, 'kind' | 'id'>): ProspectPlace[] {
  const ofTheContact = useQuery({ ...organizationsOfContactQuery(id), enabled: kind === 'person' })
  const organization = useQuery({ ...organizationQuery(id), enabled: kind === 'organization' })

  if (kind === 'person') return ofTheContact.data?.items ?? []
  const address = organization.data?.address

  return address ? [address] : []
}

export function useContactTimelineLinks(contactId: string) {
  return useInfiniteQuery(timelineQuery(contactId)).data?.pages[0]?._links
}

export function useOrganizationTimelineLinks(organizationId: string) {
  return useInfiniteQuery(organizationTimelineQuery(organizationId)).data?.pages[0]?._links
}
