import type { QueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

type Account = components['schemas']['AccountResource']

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
