import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'

export type Tags = components['schemas']['TagsResource']
export type Tag = components['schemas']['TagResource']
export type ContactTags = components['schemas']['ContactTagsResource']
export type SuggestedTags = components['schemas']['SuggestedTagsResource']
export type TagFamily = components['schemas']['TagFamilyResource']['family']

export const organizationTagsQuery = (organizationId: string) =>
  api.queryOptions('get', '/api/organizations/{id}/tags', { params: { path: { id: organizationId } } })

export const contactTagsQuery = (contactId: string) =>
  api.queryOptions('get', '/api/contacts/{id}/tags', { params: { path: { id: contactId } } })

export const suggestedTagsQuery = () => api.queryOptions('get', '/api/tags')

export const tagKeys = { suggested: ['get', '/api/tags'] } as const
