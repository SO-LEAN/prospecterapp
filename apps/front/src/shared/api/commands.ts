import { type UseMutationOptions, useMutation } from '@tanstack/react-query'
import type { FetchResponse, MaybeOptionalInit } from 'openapi-fetch'
import { fetchClient } from './client'
import type { components, paths } from './schema'

export type Link = components['schemas']['LinkResource']

type HttpMethod = 'post' | 'patch' | 'put' | 'delete'

/**
 * Each command the SPA sends, with the contract's method and path that its link targets. The SPA never sends a
 * command to these paths: it follows the link the API gave (ADR 0224, 0254). The table only types each command's
 * body, query and answer.
 */
type Commands = Table<{
  addContact: ['post', '/api/organizations/{id}/contacts']
  changeContactDetailsOfContact: ['patch', '/api/contacts/{id}/contact-details']
  changeContactJobTitle: ['patch', '/api/contacts/{id}/job-title']
  changeContactPicture: ['post', '/api/contacts/{id}/picture']
  changeContactTitle: ['patch', '/api/contacts/{id}/title']
  dismissPossibleDuplicateOfContact: ['delete', '/api/contacts/{id}/possible-duplicates/{duplicateId}']
  eraseToDo: ['delete', '/api/to-dos/{id}']
  forgetContact: ['delete', '/api/contacts/{id}']
  noteOrganizationToDo: ['post', '/api/organizations/{id}/to-dos']
  noteToDo: ['post', '/api/contacts/{id}/to-dos']
  renameContact: ['patch', '/api/contacts/{id}/name']
  reviseToDo: ['patch', '/api/to-dos/{id}']
  startProspecting: ['post', '/api/organizations']
  tagContact: ['post', '/api/contacts/{id}/tags']
  tagOrganization: ['post', '/api/organizations/{id}/tags']
  takeOffContactTag: ['delete', '/api/contacts/{id}/tags/{tag}']
  takeOffOrganizationTag: ['delete', '/api/organizations/{id}/tags/{tag}']
  tickOffToDo: ['post', '/api/to-dos/{id}/done']
  untickToDo: ['delete', '/api/to-dos/{id}/done']
  writeObservations: ['patch', '/api/organizations/{id}/observations']
}>

type Table<T extends Record<string, [HttpMethod, keyof paths]>> = T

export type Command = keyof Commands

type Operation<C extends Command> = Commands[C] extends [
  infer M extends HttpMethod,
  infer P extends keyof paths,
]
  ? paths[P][M]
  : never

type Init<C extends Command> = Commands[C] extends [infer M extends HttpMethod, infer P extends keyof paths]
  ? NonNullable<MaybeOptionalInit<paths[P], M>>
  : never

type QueryOf<C extends Command> = Operation<C> extends { parameters: { query?: infer Query } } ? Query : never

type Answered<C extends Command> = Required<
  FetchResponse<NonNullable<Operation<C>>, Init<C>, 'application/json'>
>

/** What a command answers, as the contract types it. */
export type Answer<C extends Command> = Answered<C>['data']

/** What the API answers when it refuses the command, as the contract types it. */
export type Refusal<C extends Command> = Answered<C>['error']

/**
 * What the SPA sends: the link it follows, and the command's body and query as the contract types them. A gesture
 * shows only while its link is there, so a link may be read where its type says it may be missing.
 */
export type Sent<C extends Command> = { link: Link | undefined } & Omit<Init<C>, 'params'> &
  ([QueryOf<C>] extends [never] ? unknown : { params?: { query?: QueryOf<C> } })

/**
 * Sends a command where its link points, by its link's method. The link's path is none of the contract's literal
 * paths, so the typed client takes it through the only cast of the SPA's commands. The command names the body, query
 * and answer the contract gives it. Without its link, nothing is sent.
 */
export async function perform<C extends Command>(command: C, { link, ...init }: Sent<C>): Promise<Answer<C>> {
  if (link === undefined) {
    throw new Error(`No link offers ${command}`)
  }
  const { data, error } = await fetchClient.request(link.method as never, link.href as never, init as never)
  if (error !== undefined) {
    throw error
  }
  return data as Answer<C>
}

/** A command as a mutation: `mutate({ link, body })` follows the link, and the options say what follows the answer. */
export function useCommand<C extends Command>(
  command: C,
  options?: Omit<UseMutationOptions<Answer<C>, Refusal<C>, Sent<C>>, 'mutationFn'>,
) {
  return useMutation({ mutationFn: (sent) => perform(command, sent), ...options })
}
