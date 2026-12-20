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
  acceptSignUp: ['post', '/api/sign-ups/{id}/acceptance']
  addContact: ['post', '/api/organizations/{id}/contacts']
  addInactivePeriod: ['post', '/api/me/booking-page/inactive-periods']
  addRecipient: ['post', '/api/campaigns/{id}/recipients']
  addRecipientsByTags: ['post', '/api/campaigns/{id}/recipients/by-tags']
  attachFile: ['post', '/api/exchanges/{id}/attachments']
  attachSignUp: ['post', '/api/sign-ups/{id}/attachment']
  attachToHolding: ['patch', '/api/organizations/{id}/holding']
  cancelExchange: ['post', '/api/exchanges/{id}/cancellation']
  changeBookingLink: ['post', '/api/me/booking-page/link']
  changeContactDetails: ['patch', '/api/organizations/{id}/contact-details']
  changeContactDetailsOfContact: ['patch', '/api/contacts/{id}/contact-details']
  changeContactJobTitle: ['patch', '/api/contacts/{id}/job-title']
  changeContactPicture: ['post', '/api/contacts/{id}/picture']
  changeContactTitle: ['patch', '/api/contacts/{id}/title']
  changeLogo: ['post', '/api/organizations/{id}/logo']
  changeMyContactDetails: ['patch', '/api/me/contact-details']
  changeMyLoginEmail: ['patch', '/api/me/sign-in/login-email']
  changeMyName: ['patch', '/api/me/name']
  changeMyOrganizationLogo: ['post', '/api/me/organization/logo']
  changeMyPicture: ['post', '/api/me/picture']
  changeMyPlatforms: ['patch', '/api/me/platforms']
  changeMyReminders: ['patch', '/api/me/reminders']
  changeRoles: ['patch', '/api/me/team/members/{member}/roles']
  chooseSlotDuration: ['patch', '/api/me/booking-page/slot-duration']
  closeBooking: ['delete', '/api/me/booking-page/opening']
  collect: ['post', '/api/contacts']
  confirmMyEmailChange: ['post', '/api/me/sign-in/email-change/confirmation']
  configureGmailNotifications: ['patch', '/api/me/organization/clients/google/gmail-notifications']
  configureGoogleClient: ['patch', '/api/me/organization/clients/google']
  connectGoogle: ['post', '/api/me/connections/google/authorizations']
  correctExchange: ['patch', '/api/exchanges/{id}/facts']
  correctText: ['patch', '/api/exchanges/{id}/text']
  correctVenue: ['patch', '/api/exchanges/{id}/venue']
  detachFromHolding: ['delete', '/api/organizations/{id}/holding']
  disconnectGoogle: ['delete', '/api/me/connections/google']
  discardCampaign: ['delete', '/api/campaigns/{id}']
  dismissPossibleDuplicate: ['delete', '/api/organizations/{id}/possible-duplicates/{duplicateId}']
  dismissPossibleDuplicateOfContact: ['delete', '/api/contacts/{id}/possible-duplicates/{duplicateId}']
  dismissRecipient: ['post', '/api/campaigns/{id}/recipients/{contactId}/dismissal']
  eraseExchange: ['delete', '/api/exchanges/{id}']
  eraseOpportunity: ['delete', '/api/opportunities/{id}']
  eraseToDo: ['delete', '/api/to-dos/{id}']
  forgetContact: ['delete', '/api/contacts/{id}']
  freezeCampaign: ['post', '/api/campaigns/{id}/freeze']
  freezeSignUp: ['post', '/api/sign-ups/{id}/freeze']
  importGmail: ['post', '/api/me/connections/google/gmail-import/authorizations']
  markDone: ['post', '/api/exchanges/{id}/done']
  markMissed: ['post', '/api/exchanges/{id}/missed']
  linkExchange: ['post', '/api/opportunities/{id}/exchanges/{exchangeId}']
  loseOpportunity: ['post', '/api/opportunities/{id}/lost']
  move: ['patch', '/api/exchanges/{id}/moment']
  moveOpportunity: ['patch', '/api/opportunities/{id}/stage']
  noteCampaignExchange: ['post', '/api/campaigns/{id}/recipients/{contactId}/exchanges']
  noteExchange: ['post', '/api/contacts/{id}/exchanges']
  noteOrganizationExchange: ['post', '/api/organizations/{id}/exchanges']
  noteOrganizationToDo: ['post', '/api/organizations/{id}/to-dos']
  noteToDo: ['post', '/api/contacts/{id}/to-dos']
  offerChannels: ['patch', '/api/me/booking-page/channels']
  openBooking: ['post', '/api/me/booking-page/opening']
  openOpportunity: ['post', '/api/opportunities']
  planExchange: ['post', '/api/contacts/{id}/upcoming-exchanges']
  planOrganizationExchange: ['post', '/api/organizations/{id}/upcoming-exchanges']
  prepare: ['post', '/api/campaigns']
  refuseSignUp: ['post', '/api/sign-ups/{id}/refusal']
  registerMember: ['post', '/api/me/team/members']
  removeMember: ['delete', '/api/me/team/members/{member}']
  requireTwoFactor: ['put', '/api/me/two-factor-requirement']
  requestMyEmailChange: ['post', '/api/me/sign-in/email-change']
  resetSecondFactor: ['delete', '/api/me/team/members/{member}/second-factor']
  reimportContactGmail: ['post', '/api/contacts/{id}/gmail-reimports']
  reimportOrganizationGmail: ['post', '/api/organizations/{id}/gmail-reimports']
  relocate: ['patch', '/api/organizations/{id}/address']
  relocateMyOrganization: ['patch', '/api/me/organization/address']
  removeAttachment: ['delete', '/api/exchanges/{id}/attachments/{attachmentId}']
  removeFromOrganization: ['delete', '/api/organizations/{id}/contacts/{personId}']
  removeGmailNotifications: ['delete', '/api/me/organization/clients/google/gmail-notifications']
  removeGoogleClient: ['delete', '/api/me/organization/clients/google']
  removeInactivePeriod: ['delete', '/api/me/booking-page/inactive-periods/{id}']
  removeLogo: ['delete', '/api/organizations/{id}/logo']
  removeMyOrganizationLogo: ['delete', '/api/me/organization/logo']
  removeRecipient: ['delete', '/api/campaigns/{id}/recipients/{contactId}']
  renameContact: ['patch', '/api/contacts/{id}/name']
  retryFailedPushes: ['post', '/api/me/connections/google/retries']
  retryGooglePush: ['post', '/api/exchanges/{id}/google-sync/retries']
  reviseCampaign: ['patch', '/api/campaigns/{id}']
  reviseFromDirectory: ['post', '/api/organizations/{id}/directory-revision']
  reviseLegalIdentity: ['patch', '/api/organizations/{id}/legal-identity']
  reviseMyOrganizationIdentity: ['patch', '/api/me/organization/legal-identity']
  reviseOpportunity: ['patch', '/api/opportunities/{id}']
  reviseToDo: ['patch', '/api/to-dos/{id}']
  setDailyCap: ['patch', '/api/campaigns/{id}/daily-cap']
  setMyPassword: ['put', '/api/me/sign-in/password']
  signMeOutEverywhere: ['post', '/api/me/sign-in/global-sign-out']
  setWindows: ['patch', '/api/me/booking-page/windows']
  startCampaign: ['post', '/api/campaigns/{id}/start']
  startProspecting: ['post', '/api/organizations']
  stopCampaign: ['post', '/api/campaigns/{id}/stop']
  stopGmailImport: ['delete', '/api/me/connections/google/gmail-import']
  stopProspecting: ['delete', '/api/organizations/{id}']
  stopRequiringTwoFactor: ['delete', '/api/me/two-factor-requirement']
  synchronizeSchoolHolidays: ['post', '/api/school-holidays/synchronize']
  tagContact: ['post', '/api/contacts/{id}/tags']
  tagOrganization: ['post', '/api/organizations/{id}/tags']
  takeOffContactTag: ['delete', '/api/contacts/{id}/tags/{tag}']
  takeOffOrganizationTag: ['delete', '/api/organizations/{id}/tags/{tag}']
  tickOffToDo: ['post', '/api/to-dos/{id}/done']
  transferContact: ['post', '/api/contacts/{id}/transfers']
  turnMyAuthenticatorAppOff: ['delete', '/api/me/sign-in/authenticator-app']
  unlinkExchange: ['delete', '/api/opportunities/{id}/exchanges/{exchangeId}']
  untickToDo: ['delete', '/api/to-dos/{id}/done']
  winOpportunity: ['post', '/api/opportunities/{id}/won']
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
 * Sends a command where its link points, by its link's method, and gives its answer with its response, whose headers
 * say where a created resource is. The link's path is none of the contract's literal paths, so the typed client takes
 * it through the only cast of the SPA's commands. The command names the body, query and answer the contract gives it.
 * Without its link, nothing is sent.
 */
export async function performWithItsResponse<C extends Command>(
  command: C,
  { link, ...init }: Sent<C>,
): Promise<{ answer: Answer<C>; response: Response }> {
  if (link === undefined) {
    throw new Error(`No link offers ${command}`)
  }
  const { data, error, response } = await fetchClient.request(
    link.method as never,
    link.href as never,
    init as never,
  )
  if (error !== undefined) {
    throw error
  }
  return { answer: data as Answer<C>, response }
}

/** Sends a command where its link points, and gives its answer. */
export async function perform<C extends Command>(command: C, sent: Sent<C>): Promise<Answer<C>> {
  return (await performWithItsResponse(command, sent)).answer
}

/** A command as a mutation: `mutate({ link, body })` follows the link, and the options say what follows the answer. */
export function useCommand<C extends Command>(
  command: C,
  options?: Omit<UseMutationOptions<Answer<C>, Refusal<C>, Sent<C>>, 'mutationFn'>,
) {
  return useMutation({ mutationFn: (sent) => perform(command, sent), ...options })
}
