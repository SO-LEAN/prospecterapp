import { infiniteQueryOptions, queryOptions } from '@tanstack/react-query'
import { api, fetchClient } from '@/shared/api/client'
import { queryKeys } from '@/shared/api/keys'
import { readRecord } from '@/shared/api/records'
import type { components } from '@/shared/api/schema'
import { dataOf, nextSliceOf } from '@/shared/api/slices'

export type Contact = components['schemas']['ContactResource']
export type ContactInList = components['schemas']['ContactInListResource']
export type OrganizationOfContact = components['schemas']['OrganizationOfContactResource']
export type TagsOfContact = components['schemas']['TagsOfContactResource']

/** The contacts that the search finds, slice by slice. "Load more" asks for the next slice. */
export const contactSlicesQuery = (q: string) =>
  infiniteQueryOptions({
    queryKey: ['get', '/api/contacts', { params: { query: { q } } }, 'slices'],
    queryFn: async ({ pageParam, signal }) =>
      dataOf(await fetchClient.GET('/api/contacts', { params: { query: { q, after: pageParam } }, signal })),
    initialPageParam: undefined as string | undefined,
    getNextPageParam: (slice) => nextSliceOf(slice._links),
  })

/** A contact, read through my account's template: no result gave its address (ADR 0251). */
export const contactQuery = (id: string) =>
  queryOptions({
    queryKey: [...queryKeys.contact, { params: { path: { id } } }] as const,
    queryFn: (reading) => readRecord('contact', { id }, reading),
  })

export const organizationsOfContactQuery = (id: string) =>
  api.queryOptions('get', '/api/contacts/{id}/organizations', { params: { path: { id } } })

/** Who has the phone number: the organizations I prospect and the contacts. The API reads the number however it is written. */
export const callerQuery = (phoneNumber: string) =>
  api.queryOptions('get', '/api/phone-numbers/{phoneNumber}', { params: { path: { phoneNumber } } })

export const fullNameOf = (contact: Pick<Contact, 'name'>) =>
  [contact.name.firstName, contact.name.lastName].filter(Boolean).join(' ')
