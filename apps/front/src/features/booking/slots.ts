/** "Europe/Paris" -> "Paris", "America/New_York" -> "New York": the city that a time zone is named after. */
export function cityOf(timeZone: string): string {
  return (timeZone.split('/').pop() ?? timeZone).replaceAll('_', ' ')
}

const SLOT_MS = 15 * 60_000

/** When a 15-minute slot that starts at a moment ends */
export function endOf(slot: string): string {
  return new Date(new Date(slot).getTime() + SLOT_MS).toISOString()
}
