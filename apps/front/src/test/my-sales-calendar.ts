import type { QueryClient } from '@tanstack/react-query'
import { api } from '@/shared/api/client'
import type { components } from '@/shared/api/schema'
import { salesCalendarOf } from '@/shared/lib/sales-calendar'

type SalesCalendarAnswer = components['schemas']['SalesCalendarResource']
type PublicHoliday = components['schemas']['PublicHolidayResource']['holiday']
type SchoolHolidays = components['schemas']['SchoolHolidaysResource']

const REGIONAL = true

/** France's public holidays from 2025 to 2029, as the core computes them. Alsace-Moselle alone keeps the regional ones. */
const PUBLIC_HOLIDAYS: Record<number, [string, PublicHoliday, boolean?][]> = {
  2025: [
    ['2025-01-01', 'newYearsDay'],
    ['2025-04-18', 'goodFriday', REGIONAL],
    ['2025-04-21', 'easterMonday'],
    ['2025-05-01', 'labourDay'],
    ['2025-05-08', 'victoryInEurope'],
    ['2025-05-29', 'ascension'],
    ['2025-06-09', 'whitMonday'],
    ['2025-07-14', 'bastilleDay'],
    ['2025-08-15', 'assumption'],
    ['2025-11-01', 'allSaints'],
    ['2025-11-11', 'armistice'],
    ['2025-12-25', 'christmas'],
    ['2025-12-26', 'saintStephensDay', REGIONAL],
  ],
  2026: [
    ['2026-01-01', 'newYearsDay'],
    ['2026-04-03', 'goodFriday', REGIONAL],
    ['2026-04-06', 'easterMonday'],
    ['2026-05-01', 'labourDay'],
    ['2026-05-08', 'victoryInEurope'],
    ['2026-05-14', 'ascension'],
    ['2026-05-25', 'whitMonday'],
    ['2026-07-14', 'bastilleDay'],
    ['2026-08-15', 'assumption'],
    ['2026-11-01', 'allSaints'],
    ['2026-11-11', 'armistice'],
    ['2026-12-25', 'christmas'],
    ['2026-12-26', 'saintStephensDay', REGIONAL],
  ],
  2027: [
    ['2027-01-01', 'newYearsDay'],
    ['2027-03-26', 'goodFriday', REGIONAL],
    ['2027-03-29', 'easterMonday'],
    ['2027-05-01', 'labourDay'],
    ['2027-05-06', 'ascension'],
    ['2027-05-08', 'victoryInEurope'],
    ['2027-05-17', 'whitMonday'],
    ['2027-07-14', 'bastilleDay'],
    ['2027-08-15', 'assumption'],
    ['2027-11-01', 'allSaints'],
    ['2027-11-11', 'armistice'],
    ['2027-12-25', 'christmas'],
    ['2027-12-26', 'saintStephensDay', REGIONAL],
  ],
  2028: [
    ['2028-01-01', 'newYearsDay'],
    ['2028-04-14', 'goodFriday', REGIONAL],
    ['2028-04-17', 'easterMonday'],
    ['2028-05-01', 'labourDay'],
    ['2028-05-08', 'victoryInEurope'],
    ['2028-05-25', 'ascension'],
    ['2028-06-05', 'whitMonday'],
    ['2028-07-14', 'bastilleDay'],
    ['2028-08-15', 'assumption'],
    ['2028-11-01', 'allSaints'],
    ['2028-11-11', 'armistice'],
    ['2028-12-25', 'christmas'],
    ['2028-12-26', 'saintStephensDay', REGIONAL],
  ],
  2029: [
    ['2029-01-01', 'newYearsDay'],
    ['2029-03-30', 'goodFriday', REGIONAL],
    ['2029-04-02', 'easterMonday'],
    ['2029-05-01', 'labourDay'],
    ['2029-05-08', 'victoryInEurope'],
    ['2029-05-10', 'ascension'],
    ['2029-05-21', 'whitMonday'],
    ['2029-07-14', 'bastilleDay'],
    ['2029-08-15', 'assumption'],
    ['2029-11-01', 'allSaints'],
    ['2029-11-11', 'armistice'],
    ['2029-12-25', 'christmas'],
    ['2029-12-26', 'saintStephensDay', REGIONAL],
  ],
}

/** The likely bridges from 2025 to 2029, with the public holiday each one joins to the weekend. */
const LIKELY_BRIDGES: Record<number, [string, PublicHoliday][]> = {
  2025: [
    ['2025-05-02', 'labourDay'],
    ['2025-05-09', 'victoryInEurope'],
    ['2025-05-30', 'ascension'],
    ['2025-11-10', 'armistice'],
  ],
  2026: [
    ['2026-01-02', 'newYearsDay'],
    ['2026-05-15', 'ascension'],
    ['2026-07-13', 'bastilleDay'],
  ],
  2027: [
    ['2027-05-07', 'ascension'],
    ['2027-11-12', 'armistice'],
  ],
  2028: [
    ['2028-05-26', 'ascension'],
    ['2028-08-14', 'assumption'],
  ],
  2029: [
    ['2029-04-30', 'labourDay'],
    ['2029-05-07', 'victoryInEurope'],
    ['2029-05-11', 'ascension'],
    ['2029-11-02', 'allSaints'],
    ['2029-12-24', 'christmas'],
    ['2029-12-31', 'newYearsDay'],
  ],
}

type Period = [SchoolHolidays['holidays'], string, string]

/** The school holidays every zone shares, from their first day until the day school starts again. */
const EVERY_ZONE: Period[] = [
  ['allSaints', '2025-10-18', '2025-11-03'],
  ['christmas', '2025-12-20', '2026-01-05'],
  ['ascensionBridge', '2026-05-14', '2026-05-18'],
  ['summer', '2026-07-04', '2026-09-01'],
  ['allSaints', '2026-10-17', '2026-11-02'],
  ['christmas', '2026-12-19', '2027-01-04'],
  ['ascensionBridge', '2027-05-06', '2027-05-10'],
  ['summer', '2027-07-03', '2027-09-02'],
  ['allSaints', '2027-10-23', '2027-11-08'],
  ['christmas', '2027-12-18', '2028-01-03'],
  ['ascensionBridge', '2028-05-25', '2028-05-29'],
]

/** Each zone's own winter and spring holidays. */
const OWN_HOLIDAYS: Record<SchoolHolidays['zone'], Period[]> = {
  A: [
    ['winter', '2026-02-07', '2026-02-23'],
    ['spring', '2026-04-04', '2026-04-20'],
    ['winter', '2027-02-13', '2027-03-01'],
    ['spring', '2027-04-10', '2027-04-26'],
    ['winter', '2028-02-19', '2028-03-06'],
    ['spring', '2028-04-22', '2028-05-09'],
  ],
  B: [
    ['winter', '2026-02-14', '2026-03-02'],
    ['spring', '2026-04-11', '2026-04-27'],
    ['winter', '2027-02-20', '2027-03-08'],
    ['spring', '2027-04-17', '2027-05-03'],
    ['winter', '2028-02-05', '2028-02-21'],
    ['spring', '2028-04-08', '2028-04-24'],
  ],
  C: [
    ['winter', '2026-02-21', '2026-03-09'],
    ['spring', '2026-04-18', '2026-05-04'],
    ['winter', '2027-02-06', '2027-02-22'],
    ['spring', '2027-04-03', '2027-04-19'],
    ['winter', '2028-02-12', '2028-02-28'],
    ['spring', '2028-04-15', '2028-05-02'],
  ],
}

const SCHOOL_HOLIDAYS: SchoolHolidays[] = (['A', 'B', 'C'] as const).flatMap((zone) =>
  [...EVERY_ZONE, ...OWN_HOLIDAYS[zone]].map(([holidays, from, until]) => ({ holidays, zone, from, until })),
)

/** The region whose public holidays an answer gives. */
export type Region = SalesCalendarAnswer['holidayCalendar']

/** The answer of `GET /api/me/sales-calendar` for a whole year, for an account in a region. */
export function mySalesCalendarFor(year: number, region: Region = 'alsaceMoselle'): SalesCalendarAnswer {
  const keptInTheRegion = ([, , regional]: [string, PublicHoliday, boolean?]) =>
    region === 'alsaceMoselle' || !regional

  return {
    holidayCalendar: region,
    publicHolidays: (PUBLIC_HOLIDAYS[year] ?? [])
      .filter(keptInTheRegion)
      .map(([day, holiday, regional]) => ({ day, holiday, regional: regional === REGIONAL })),
    likelyBridges: (LIKELY_BRIDGES[year] ?? []).map(([day, holiday]) => ({ day, holiday })),
    schoolHolidays: SCHOOL_HOLIDAYS.filter(
      ({ from, until }) => from < `${year + 1}-01-01` && until > `${year}-01-01`,
    ),
    _links: { self: { href: `/api/me/sales-calendar?year=${year}`, method: 'GET' } },
  }
}

/**
 * The years whose sales calendar the tests put in the cache: every year the API answers, so that a test's day far
 * ahead reads a calendar too. The years without a public holiday above answer none.
 */
const YEARS_READ = Array.from({ length: 101 }, (_, index) => 2000 + index)

/** Puts my account's sales calendar in the cache, each year as the API answers it, so that no screen asks for it. */
export function mySalesCalendarIs(queryClient: QueryClient, region: Region = 'alsaceMoselle') {
  for (const year of YEARS_READ) {
    queryClient.setQueryData(salesCalendarKeyOf(year), mySalesCalendarFor(year, region))
  }
}

const salesCalendarKeyOf = (year: number) =>
  api.queryOptions('get', '/api/me/sales-calendar', { params: { query: { year } } }).queryKey

/** The sales calendar of an account in Strasbourg, as the screens build it from the API's answers. */
export const THE_SALES_CALENDAR_IN_STRASBOURG = salesCalendarOf(
  YEARS_READ.map((year) => mySalesCalendarFor(year)),
)

/** The sales calendar of an account in Paris, as the screens build it from the API's answers. */
export const THE_SALES_CALENDAR_IN_PARIS = salesCalendarOf(
  YEARS_READ.map((year) => mySalesCalendarFor(year, 'national')),
)

/** A cache that already holds my account's sales calendar, for an account in Strasbourg. */
export function withMySalesCalendar(queryClient: QueryClient): QueryClient {
  mySalesCalendarIs(queryClient)
  return queryClient
}
