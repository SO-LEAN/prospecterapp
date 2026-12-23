/** "2026-12-25", on the browser's clock. */
export const isoDayOf = (day: Date) =>
  `${day.getFullYear()}-${twoDigits(day.getMonth() + 1)}-${twoDigits(day.getDate())}`

/** At midnight on the browser's clock. */
export const dayOfIso = (written: string) => new Date(`${written}T00:00`)

const twoDigits = (value: number) => String(value).padStart(2, '0')
