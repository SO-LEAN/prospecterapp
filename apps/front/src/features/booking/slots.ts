/** "Europe/Paris" -> "Paris", "America/New_York" -> "New York": the city that a time zone is named after. */
export function cityOf(timeZone: string): string {
  return (timeZone.split('/').pop() ?? timeZone).replaceAll('_', ' ')
}

const MINUTE_MS = 60_000

/** The end of a slot that starts at the given moment and lasts the page's minutes */
export function endOf(slot: string, minutes: number): string {
  return new Date(new Date(slot).getTime() + minutes * MINUTE_MS).toISOString()
}
