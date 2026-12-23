import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type ToDo = components['schemas']['ToDoResource']
export type ToDoList = components['schemas']['ToDoListResource']
export type ToDoInput = components['schemas']['ToDoInput']

export const contactNameOf = ({ name }: NonNullable<ToDo['contact']>) =>
  [name.firstName, name.lastName].filter(Boolean).join(' ')

/** Read in full: a contact has only a handful (ADR 0113). */
export const contactToDosQuery = (contactId: string) =>
  api.queryOptions('get', '/api/contacts/{id}/to-dos', { params: { path: { id: contactId } } })

export const organizationToDosQuery = (organizationId: string) =>
  api.queryOptions('get', '/api/organizations/{id}/to-dos', { params: { path: { id: organizationId } } })

export const toDoKeys = {
  ofContacts: ['get', '/api/contacts/{id}/to-dos'],
  ofOrganizations: ['get', '/api/organizations/{id}/to-dos'],
  mine: ['get', '/api/me/to-dos'],
} as const
