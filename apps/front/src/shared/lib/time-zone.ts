/** The API reads a day without an hour, such as a to-do's due date, in that zone (ADR 0134). */
export const readerTimeZone = () => Intl.DateTimeFormat().resolvedOptions().timeZone
