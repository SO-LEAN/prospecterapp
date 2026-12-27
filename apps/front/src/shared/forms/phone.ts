import { AsYouType, parsePhoneNumberFromString } from 'libphonenumber-js'

/** The API reads a number typed without its country code as French. */
const DIALED_FROM = 'FR'

/** « 06 12 34 56 78 » */
export const phoneAsTyped = (typed: string): string => new AsYouType(DIALED_FROM).input(typed)

/** « +33 6 12 34 56 78 ». A number it cannot read stays as typed. */
export const phoneAsRead = (typed: string): string =>
  parsePhoneNumberFromString(typed, DIALED_FROM)?.formatInternational() ?? typed
