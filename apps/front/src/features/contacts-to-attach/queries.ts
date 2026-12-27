import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type ContactToAttach = components['schemas']['ContactToAttachResource']
export type ToAttach = components['schemas']['ToAttachResource']

export const proposedOrganizationQuery = (contactId: string) =>
  api.queryOptions('get', '/api/contacts/{id}/proposed-organization', { params: { path: { id: contactId } } })

export const organizationsFoundQuery = (q: string) =>
  api.queryOptions('get', '/api/organizations', { params: { query: { q } } })

export const nameOf = (contact: Pick<ContactToAttach, 'name'>) =>
  [contact.name.firstName, contact.name.lastName].filter(Boolean).join(' ')

/** « acme.fr » → « Acme ». */
export function organizationNamedAfter(email: string): string {
  const domain = email.slice(email.lastIndexOf('@') + 1)
  const name = domain.split('.')[0] ?? ''
  return name.charAt(0).toUpperCase() + name.slice(1)
}

export const domainOf = (email: string) => email.slice(email.lastIndexOf('@') + 1)
