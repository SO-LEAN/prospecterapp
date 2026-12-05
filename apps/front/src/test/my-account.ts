import type { QueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

type Account = components['schemas']['AccountResource']

/** The templates of the records my account lets a prospector with the right to manage personal data read (ADR 0251). */
export const THE_RECORDS_TEMPLATES = {
  organization: { href: '/api/organizations/{id}', method: 'GET', templated: true },
  contact: { href: '/api/contacts/{id}', method: 'GET', templated: true },
  campaign: { href: '/api/campaigns/{id}{?timeZone}', method: 'GET', templated: true },
} satisfies Partial<Account['_links']>

/** Ada Lovelace's account, its organization in Strasbourg: Alsace-Moselle's public holidays apply. */
export const AN_ACCOUNT_IN_STRASBOURG: Account = {
  name: { firstName: 'Ada', lastName: 'Lovelace' },
  contactDetails: { email: null, phoneNumber: null, language: null, links: [] },
  organization: {
    legalIdentity: { corporateName: 'Babbage & Co' },
    address: { street: null, postalCode: '67000', city: 'Strasbourg', country: 'FR' },
  },
  _links: { self: { href: '/api/me', method: 'GET' } },
}

/** Puts my account in the cache, as the app shell reads it before any page. */
export function myAccountIs(queryClient: QueryClient, account: Account = AN_ACCOUNT_IN_STRASBOURG) {
  queryClient.setQueryData(api.queryOptions('get', '/api/me').queryKey, account)
}
