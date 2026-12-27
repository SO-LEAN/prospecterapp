/**
 * The push's result comes a few seconds after the exchange is planned (ADR 0137). A few readings, slower and slower,
 * never poll the API steadily.
 */
const PAUSES_MS = [1_000, 2_000, 4_000, 8_000, 15_000] as const

export const pauseBeforeReadingAgain = (awaited: boolean, readings: number): number | false =>
  awaited ? (PAUSES_MS[readings - 1] ?? false) : false
