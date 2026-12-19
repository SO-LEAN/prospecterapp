import { infiniteQueryOptions } from '@tanstack/react-query'
import { api, fetchClient } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { dataOf, nextSliceOf } from '@/shared/api/slices'

export type Contact = components['schemas']['ContactResource']
export type ContactInList = components['schemas']['ContactInListResource']
export type OrganizationOfContact = components['schemas']['OrganizationOfContactResource']
export type TagsOfContact = components['schemas']['TagsOfContactResource']

/** The orders the search lists the contacts in: the most recently collected first by default. */
export type ContactsOrder = components['schemas']['ContactListQuery']['order']

export const CONTACTS_ORDERS = ['newest', 'warmest', 'coldest'] as const satisfies ContactsOrder[]

/**
 * How the search lists the contacts it finds: in which order, and which temperatures it keeps, separated by commas.
 * The address keeps them, except their defaults.
 */
export type ContactsView = { order?: ContactsOrder; temperature?: string }

/**
 * The contacts that the search finds, slice by slice. "Load more" asks for the next slice. `withoutOthers` leaves out
 * the contacts a colleague holds until they attach them (ADR 0146).
 */
export const contactSlicesQuery = (q: string, withoutOthers = false, view: ContactsView = {}) => {
  const query = withoutOthers ? { q, withoutOthersContacts: true, ...view } : { q, ...view }
  return infiniteQueryOptions({
    queryKey: ['get', '/api/contacts', { params: { query } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(
        await fetchClient.GET('/api/contacts', { params: { query: { ...query, after: pageParam } }, signal }),
      ),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })
}

export const contactQuery = (id: string) =>
  api.queryOptions('get', '/api/contacts/{id}', { params: { path: { id } } })

export const organizationsOfContactQuery = (id: string) =>
  api.queryOptions('get', '/api/contacts/{id}/organizations', { params: { path: { id } } })

/** Who has the phone number: the organizations I prospect and the contacts. The API reads the number however it is written. */
export const callerQuery = (phoneNumber: string) =>
  api.queryOptions('get', '/api/phone-numbers/{phoneNumber}', { params: { path: { phoneNumber } } })

export const fullNameOf = (contact: Pick<Contact, 'name'>) =>
  [contact.name.firstName, contact.name.lastName].filter(Boolean).join(' ')
