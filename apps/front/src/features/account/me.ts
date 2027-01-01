import { isProblem } from '@/shared/api/problem'
import { rememberLanguage } from '@/shared/i18n/language'
import { memberFirstName, memberName, type ShownMember } from '@/shared/lib/member-name'
import type { Account } from './mutations'

const asShown = (account: Account): ShownMember => ({
  name: account.name,
  email: account.contactDetails.email,
})

export const myName = (account: Account) => memberName(asShown(account))

export const myFirstName = (account: Account) => memberFirstName(asShown(account))

/** The language my account chose wins over the one this browser remembers, which stays while it chose none. */
export function speakMyLanguage(account: Account): void {
  if (account.language) rememberLanguage(account.language)
}

export const hasAProfileToComplete = (account: Account) =>
  !account.name.firstName &&
  !account.name.lastName &&
  Boolean(account._links.changeMyName && account._links.changeMyContactDetails)

/** A reaction to a member's registration creates their profile a moment later (ADR 0101). */
export const isMyProfileBeingPrepared = (error: unknown) =>
  isProblem(error) && error.status === 404 && error.reason === 'unknownPerson'

const FIRST_DELAY_MS = 1_000
const LONGEST_WAIT_MS = 60_000

export function nextReadingOfMyProfile(readings: number): number | false {
  const waited = waitedBefore(readings)

  return waited < LONGEST_WAIT_MS ? Math.min(doubledDelay(readings), LONGEST_WAIT_MS - waited) : false
}

const doubledDelay = (readings: number) => FIRST_DELAY_MS * 2 ** (readings - 1)

/** 1 + 2 + … + 2^(n−2) seconds is 2^(n−1) − 1: one second less than the next delay. */
const waitedBefore = (readings: number) => doubledDelay(readings) - FIRST_DELAY_MS
