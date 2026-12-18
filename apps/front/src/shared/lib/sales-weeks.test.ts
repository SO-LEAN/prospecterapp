import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { dayOfIso, isoDayOf } from './iso-day'
import { nextSlowSpellIn, salesWeeksFrom } from './sales-weeks'

const TUESDAY_17_NOVEMBER_2026 = dayOfIso('2026-11-17')

describe('salesWeeksFrom', () => {
  it('starts on the Monday of the current week and gives eight weeks', () => {
    const weeks = salesWeeksFrom(TUESDAY_17_NOVEMBER_2026, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(weeks.map(({ monday }) => isoDayOf(monday))).toEqual([
      '2026-11-16',
      '2026-11-23',
      '2026-11-30',
      '2026-12-07',
      '2026-12-14',
      '2026-12-21',
      '2026-12-28',
      '2027-01-04',
    ])
  })

  it('starts on Sunday with the week that ends that day', () => {
    const [first] = salesWeeksFrom(dayOfIso('2026-11-22'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(isoDayOf(first?.monday as Date)).toBe('2026-11-16')
  })

  it('counts the working days of each week', () => {
    const weeks = salesWeeksFrom(TUESDAY_17_NOVEMBER_2026, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(weeks.map(({ workingDays }) => workingDays)).toEqual([5, 5, 5, 5, 5, 4, 4, 5])
  })

  it('finds a week of fewer than four working days slow', () => {
    const [christmas] = salesWeeksFrom(dayOfIso('2028-12-25'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(christmas).toMatchObject({ workingDays: 3, verdict: 'slow' })
  })

  it('finds a week of four working days full', () => {
    const [armistice] = salesWeeksFrom(dayOfIso('2026-11-09'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(armistice).toMatchObject({ workingDays: 4, verdict: 'full' })
  })

  it('finds a week wholly in zone B’s school holidays slow', () => {
    const [winter] = salesWeeksFrom(dayOfIso('2027-02-22'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(winter).toMatchObject({ workingDays: 5, verdict: 'slow' })
  })

  it('finds a week slow when one of the zones shown is on holiday all week, another at school', () => {
    const [winter] = salesWeeksFrom(dayOfIso('2027-02-22'), THE_SALES_CALENDAR_IN_STRASBOURG, ['A', 'C'])

    expect(winter).toMatchObject({ workingDays: 5, verdict: 'slow' })
  })

  it('names the zones shown that are on holiday all week, not one at school', () => {
    const [winter] = salesWeeksFrom(dayOfIso('2027-02-22'), THE_SALES_CALENDAR_IN_STRASBOURG, ['A', 'B', 'C'])

    expect(winter?.zonesOnHolidayAllWeek).toEqual(['A', 'B'])
  })

  it('finds a week full when every zone shown is at school', () => {
    const [march] = salesWeeksFrom(dayOfIso('2027-03-15'), THE_SALES_CALENDAR_IN_STRASBOURG, ['A', 'B', 'C'])

    expect(march).toMatchObject({ workingDays: 5, zonesOnHolidayAllWeek: [], verdict: 'full' })
  })

  it('finds no week slow for its school holidays when no zone is shown', () => {
    const [summer] = salesWeeksFrom(dayOfIso('2027-07-19'), THE_SALES_CALENDAR_IN_STRASBOURG, [])

    expect(summer).toMatchObject({ workingDays: 5, verdict: 'full' })
  })

  it('finds a week partly in school holidays full', () => {
    const [ascension] = salesWeeksFrom(dayOfIso('2026-05-11'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(ascension).toMatchObject({ workingDays: 4, verdict: 'full' })
  })

  it('finds the week after a slow one a restart', () => {
    const weeks = salesWeeksFrom(TUESDAY_17_NOVEMBER_2026, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(weeks.map(({ verdict }) => verdict)).toEqual([
      'full',
      'full',
      'full',
      'full',
      'full',
      'slow',
      'slow',
      'restart',
    ])
  })
})

describe('nextSlowSpellIn', () => {
  it('says which week is slow next, how far, the last working day before it and the day selling restarts', () => {
    const weeks = salesWeeksFrom(TUESDAY_17_NOVEMBER_2026, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    const spell = nextSlowSpellIn(weeks, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect({
      monday: isoDayOf(spell?.week.monday as Date),
      weeksAway: spell?.weeksAway,
      lastWorkingDayBefore: isoDayOf(spell?.lastWorkingDayBefore as Date),
      restart: isoDayOf(spell?.restart as Date),
    }).toEqual({
      monday: '2026-12-21',
      weeksAway: 5,
      lastWorkingDayBefore: '2026-12-18',
      restart: '2027-01-04',
    })
  })

  it('announces nothing while the slow weeks have begun and no other comes within the eight weeks', () => {
    const weeks = salesWeeksFrom(dayOfIso('2026-12-22'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(nextSlowSpellIn(weeks, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])).toBeNull()
  })

  it('restarts on the first working day of the week after the slow weeks', () => {
    const weeks = salesWeeksFrom(dayOfIso('2028-12-12'), THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])

    expect(isoDayOf(nextSlowSpellIn(weeks, THE_SALES_CALENDAR_IN_STRASBOURG, ['B'])?.restart as Date)).toBe(
      '2029-01-02',
    )
  })
})
