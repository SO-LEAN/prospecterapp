import { isoDayOf } from './iso-day'

export type SchoolHolidays = 'allSaints' | 'christmas' | 'winter' | 'spring' | 'ascensionBridge' | 'summer'

/** France's school holiday zones, each a group of académies. */
export const SCHOOL_ZONES = ['A', 'B', 'C'] as const
export type SchoolZone = (typeof SCHOOL_ZONES)[number]

/** The zone of Strasbourg and Nancy-Metz, where Prospecter started. */
export const DEFAULT_SCHOOL_ZONE: SchoolZone = 'B'

/** School holidays from their first day until the day school starts again, that day excluded. */
type Period = { holidays: SchoolHolidays; from: string; until: string }

/**
 * The school holidays that every zone shares, from data.education.gouv.fr, dataset "fr-en-calendrier-scolaire",
 * checked on 1 December 2026. Update the tables once a year, when the ministry publishes a new school year.
 * - The 2027 Ascension bridge reads 7 May to 7 May in the dataset. It is written here like the other years: from
 *   Ascension Day to the Monday after.
 * - The 2028 summer holidays are missing: the dataset does not give their end yet.
 */
const EVERY_ZONE: Period[] = [
  { holidays: 'allSaints', from: '2025-10-18', until: '2025-11-03' },
  { holidays: 'christmas', from: '2025-12-20', until: '2026-01-05' },
  { holidays: 'ascensionBridge', from: '2026-05-14', until: '2026-05-18' },
  { holidays: 'summer', from: '2026-07-04', until: '2026-09-01' },
  { holidays: 'allSaints', from: '2026-10-17', until: '2026-11-02' },
  { holidays: 'christmas', from: '2026-12-19', until: '2027-01-04' },
  { holidays: 'ascensionBridge', from: '2027-05-06', until: '2027-05-10' },
  { holidays: 'summer', from: '2027-07-03', until: '2027-09-02' },
  { holidays: 'allSaints', from: '2027-10-23', until: '2027-11-08' },
  { holidays: 'christmas', from: '2027-12-18', until: '2028-01-03' },
  { holidays: 'ascensionBridge', from: '2028-05-25', until: '2028-05-29' },
]

/** Each zone's school holidays: the shared ones, then its own winter and spring holidays. */
const ZONES: Record<SchoolZone, Period[]> = {
  A: [
    ...EVERY_ZONE,
    { holidays: 'winter', from: '2026-02-07', until: '2026-02-23' },
    { holidays: 'spring', from: '2026-04-04', until: '2026-04-20' },
    { holidays: 'winter', from: '2027-02-13', until: '2027-03-01' },
    { holidays: 'spring', from: '2027-04-10', until: '2027-04-26' },
    { holidays: 'winter', from: '2028-02-19', until: '2028-03-06' },
    { holidays: 'spring', from: '2028-04-22', until: '2028-05-09' },
  ],
  B: [
    ...EVERY_ZONE,
    { holidays: 'winter', from: '2026-02-14', until: '2026-03-02' },
    { holidays: 'spring', from: '2026-04-11', until: '2026-04-27' },
    { holidays: 'winter', from: '2027-02-20', until: '2027-03-08' },
    { holidays: 'spring', from: '2027-04-17', until: '2027-05-03' },
    { holidays: 'winter', from: '2028-02-05', until: '2028-02-21' },
    { holidays: 'spring', from: '2028-04-08', until: '2028-04-24' },
  ],
  C: [
    ...EVERY_ZONE,
    { holidays: 'winter', from: '2026-02-21', until: '2026-03-09' },
    { holidays: 'spring', from: '2026-04-18', until: '2026-05-04' },
    { holidays: 'winter', from: '2027-02-06', until: '2027-02-22' },
    { holidays: 'spring', from: '2027-04-03', until: '2027-04-19' },
    { holidays: 'winter', from: '2028-02-12', until: '2028-02-28' },
    { holidays: 'spring', from: '2028-04-15', until: '2028-05-02' },
  ],
}

/** School holidays that some of the zones shown share on a day. */
export type ZonesOnHoliday = { holidays: SchoolHolidays; zones: SchoolZone[] }

/** The zones on holiday on a day, grouped by their holidays, in the zones' order. */
export function zonesOnHoliday(day: Date, zones: readonly SchoolZone[]): ZonesOnHoliday[] {
  const onHoliday = zones.flatMap((zone) => {
    const holidays = schoolHolidaysOn(day, zone)
    return holidays ? [{ holidays, zone }] : []
  })
  const holidaysOfTheDay = new Set(onHoliday.map(({ holidays }) => holidays))

  return [...holidaysOfTheDay].map((holidays) => ({
    holidays,
    zones: onHoliday.filter((each) => each.holidays === holidays).map(({ zone }) => zone),
  }))
}

/** A zone's school holidays a day falls in, or none. */
export function schoolHolidaysOn(day: Date, zone: SchoolZone): SchoolHolidays | null {
  const written = isoDayOf(day)

  return ZONES[zone].find(({ from, until }) => from <= written && written < until)?.holidays ?? null
}
