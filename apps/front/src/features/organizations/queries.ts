import { infiniteQueryOptions } from '@tanstack/react-query'
import { api, fetchClient } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { dataOf, nextSliceOf } from '@/shared/api/slices'

export type Organization = components['schemas']['OrganizationResource']
export type OrganizationSummary = components['schemas']['OrganizationSummaryResource']
/** An organization found by the search, with the tags it carries. */
export type OrganizationInList = components['schemas']['OrganizationInListResource']
export type TagsOfOrganization = components['schemas']['TagsOfOrganizationResource']
export type StartProspectingInput = components['schemas']['StartProspectingInput']
export type OrganizationLegalIdentityInput = components['schemas']['OrganizationLegalIdentityInput']
export type CollectContactInput = components['schemas']['CollectContactInput']

/** The first slice of the organizations that the search finds, for a picker or a summary. */
export const organizationsQuery = (q: string) =>
  api.queryOptions('get', '/api/organizations', { params: { query: { q } } })

/** The orders the search lists the organizations in: the most recently prospected first by default. */
export type OrganizationsOrder = components['schemas']['OrganizationListQuery']['order']

export const ORGANIZATIONS_ORDERS = [
  'newest',
  'lastExchangeAscending',
  'lastExchangeDescending',
  'warmest',
  'coldest',
] as const satisfies OrganizationsOrder[]

/** Where my account stands with an organization, as the search deduces it from its exchanges and opportunities. */
export type ProspectingStatus = Organization['prospectingStatus']

/** The prospecting statuses, in the order an organization goes through them. */
export const PROSPECTING_STATUSES = [
  'neverContacted',
  'contacted',
  'inConversation',
  'client',
] as const satisfies ProspectingStatus[]

/**
 * How the search lists what it finds: in which order, whether it keeps only the organizations without a next step,
 * and which statuses and temperatures it keeps, separated by commas. The address keeps them, except their defaults.
 */
export type OrganizationsView = {
  order?: OrganizationsOrder
  withoutNextStep?: true
  status?: string
  temperature?: string
}

/** The organizations that the search finds, one slice at a time. "Load more" asks for the next slice. */
export const organizationSlicesQuery = (q: string, view: OrganizationsView = {}) =>
  infiniteQueryOptions({
    queryKey: ['get', '/api/organizations', { params: { query: { q, ...view } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/organizations', {
          params: { query: { q, after: pageParam, ...view } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

/**
 * The organizations that carry every chosen tag (`ESN,67`, the names without their mark), listed as the search by text
 * lists them, one slice after another. Each slice gives the total count (ADR 0143).
 */
export const taggedOrganizationSlicesQuery = (tags: string, view: OrganizationsView = {}) =>
  infiniteQueryOptions({
    queryKey: ['get', '/api/tagged-organizations', { params: { query: { tags, ...view } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/tagged-organizations', {
          params: { query: { tags, after: pageParam, ...view } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

/** A slice of the organizations the map cannot place, with how many there are, as Reporting counts them. */
export type OrganizationsToLocate = components['schemas']['OrganizationsToLocateResource']

/** The organizations the map cannot place, one slice at a time. "Load more" asks for the next slice. */
export const organizationsToLocateSlicesQuery = () =>
  infiniteQueryOptions({
    queryKey: ['get', '/api/organizations-to-locate', 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/organizations-to-locate', {
          params: { query: { after: pageParam } },
          signal,
        }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

export type OrganizationContact = components['schemas']['OrganizationContactResource']
export type OrganizationContacts = components['schemas']['OrganizationContactsResource']

export const organizationContactsQuery = (id: string) =>
  api.queryOptions('get', '/api/organizations/{id}/contacts', { params: { path: { id } } })

export type CollectedContact = components['schemas']['ContactResource']

/** A contact just collected, as its organization's contact list shows it before the API attaches it. */
export const asOrganizationContact = ({ _links, ...contact }: CollectedContact): OrganizationContact => ({
  ...contact,
  _links: { self: _links.self },
})

/** A contact's name, first name then last name. It is empty when they have none. */
export const fullNameOf = (contact: Pick<OrganizationContact, 'name'>) =>
  [contact.name.firstName, contact.name.lastName].filter(Boolean).join(' ')

/** The contacts for whom the member may note a to-do from the organization's card, by their name. */
export const contactsToNoteAToDoFor = (contacts: OrganizationContact[]) =>
  contacts.flatMap(({ _links: { noteToDo }, ...contact }) =>
    noteToDo ? [{ id: contact.id, name: fullNameOf(contact), noteToDo }] : [],
  )

/** The contacts that the picker offers: the persons my organization prospects, searched by text. */
export const contactCandidatesQuery = (q: string) =>
  api.queryOptions('get', '/api/contacts', { params: { query: { q } } })

export type Establishment = components['schemas']['EstablishmentResource']

/** The query runs once a member opens the directory. When the directory is out of reach, the query fails at once, without a retry. */
export const establishmentsQuery = (id: string) =>
  api.queryOptions(
    'get',
    '/api/organizations/{id}/establishments',
    { params: { path: { id } } },
    { retry: false },
  )

export type DirectoryComparison = components['schemas']['DirectoryComparisonResource']
export type ComparedField = components['schemas']['ComparedFieldResource']

/**
 * The organization compared with an establishment of the directory: the one chosen, or else the one with its SIRET. As
 * above, without a retry.
 */
export const directoryComparisonQuery = (id: string, siret?: string) =>
  api.queryOptions(
    'get',
    '/api/organizations/{id}/directory-comparison',
    { params: { path: { id }, query: siret ? { siret } : {} } },
    { retry: false },
  )

/** The establishments named like the organization a member is about to prospect. As above, without a retry. */
export const establishmentsNamedQuery = (name: string) =>
  api.queryOptions('get', '/api/establishments', { params: { query: { name } } }, { retry: false })

/** The name an organization's card shows: its name, else its e-mail. */
export const nameOfTheOrganization = (organization: Organization) =>
  organization.name || organization.contactDetails.email || ''

export const organizationQuery = (id: string) =>
  api.queryOptions('get', '/api/organizations/{id}', { params: { path: { id } } })
