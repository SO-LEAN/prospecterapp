import { describe, expect, it } from 'vitest'
import { THE_SALES_CALENDAR_IN_PARIS, THE_SALES_CALENDAR_IN_STRASBOURG } from '@/test/my-sales-calendar'
import { firstFreeWorkingTime, firstWorkingSlotFrom, isTaken, quarterHoursOfADay } from './time-slots'

describe('quarterHoursOfADay', () => {
  it('lists the working hours first, from 9:00 to 18:00, a quarter hour apart', () => {
    expect(quarterHoursOfADay().slice(0, 5)).toEqual(['09:00', '09:15', '09:30', '09:45', '10:00'])
  })

  it('ends the working hours at 18:00, then lists the other quarter hours of the day from midnight', () => {
    const quarterHours = quarterHoursOfADay()

    expect(quarterHours.slice(35, 39)).toEqual(['17:45', '18:00', '00:00', '00:15'])
    expect(quarterHours.slice(-2)).toEqual(['23:30', '23:45'])
    expect(quarterHours).toHaveLength(96)
  })
})

describe('isTaken', () => {
  const nineToTen = { startsAt: new Date('2026-11-25T09:00').toISOString(), durationInMinutes: 60 }

  it('takes a slot that starts during a planned exchange', () => {
    expect(isTaken({ day: '2026-11-25', time: '09:45', durationInMinutes: 15 }, [nineToTen])).toBe(true)
  })

  it('takes a slot that lasts into a planned exchange', () => {
    expect(isTaken({ day: '2026-11-25', time: '08:30', durationInMinutes: 45 }, [nineToTen])).toBe(true)
  })

  it('leaves free a slot that ends when a planned exchange starts', () => {
    expect(isTaken({ day: '2026-11-25', time: '08:45', durationInMinutes: 15 }, [nineToTen])).toBe(false)
  })

  it('leaves free a slot that starts when a planned exchange ends', () => {
    expect(isTaken({ day: '2026-11-25', time: '10:00', durationInMinutes: 15 }, [nineToTen])).toBe(false)
  })

  it('leaves free the same time on another day', () => {
    expect(isTaken({ day: '2026-11-26', time: '09:00', durationInMinutes: 15 }, [nineToTen])).toBe(false)
  })
})

describe('firstFreeWorkingTime', () => {
  const nineToTen = { startsAt: new Date('2026-11-25T09:00').toISOString(), durationInMinutes: 60 }

  it('proposes the end of the morning meeting at three in the morning', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T03:00'), 30, [nineToTen])).toBe('10:00')
  })

  it('proposes 9:00 at three in the morning of a free day', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T03:00'), 30, [])).toBe('09:00')
  })

  it('proposes the next quarter hour during the working hours', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T10:05'), 30, [nineToTen])).toBe('10:15')
  })

  it('never proposes the current time, even on the quarter hour', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T10:15'), 30, [])).toBe('10:30')
  })

  it('proposes a slot that ends at 18:00', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T17:20'), 30, [])).toBe('17:30')
  })

  it('proposes nothing once no slot ends by 18:00', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T17:35'), 30, [])).toBeNull()
  })

  it('proposes nothing for an exchange longer than the working hours', () => {
    expect(firstFreeWorkingTime('2026-11-25', new Date('2026-11-25T03:00'), 600, [])).toBeNull()
  })
})

describe('firstWorkingSlotFrom', () => {
  it('proposes 9:00 on the next working day once the working hours are over', () => {
    expect(firstWorkingSlotFrom(new Date('2026-12-24T17:50'), THE_SALES_CALENDAR_IN_STRASBOURG, 30)).toEqual({
      day: '2026-12-28',
      time: '09:00',
    })
  })

  it('proposes the same day while its working hours last', () => {
    expect(firstWorkingSlotFrom(new Date('2026-11-25T03:00'), THE_SALES_CALENDAR_IN_PARIS, 30)).toEqual({
      day: '2026-11-25',
      time: '09:00',
    })
  })

  it('skips a public holiday that is today', () => {
    expect(firstWorkingSlotFrom(new Date('2026-12-25T08:00'), THE_SALES_CALENDAR_IN_PARIS, 30)).toEqual({
      day: '2026-12-28',
      time: '09:00',
    })
  })

  it('proposes nothing for an exchange longer than the working hours', () => {
    expect(firstWorkingSlotFrom(new Date('2026-11-25T03:00'), THE_SALES_CALENDAR_IN_PARIS, 600)).toBeNull()
  })
})
