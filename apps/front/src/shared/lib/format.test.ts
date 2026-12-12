import { describe, expect, it } from 'vitest'
import {
  formatCalendarDay,
  formatCalendarDayFromNow,
  formatClockTime,
  formatDayAndWeek,
  formatDayFromNow,
  formatDayTitle,
  formatDayTitleAndWeek,
  formatFullDay,
  formatFullMoment,
  formatHour,
  formatHours,
  formatMoment,
  formatMonthName,
  formatMonthTitle,
  formatNearDay,
  formatNearDays,
  formatRange,
  formatSize,
  formatTimeLeft,
  formatUpcoming,
  formatWeekday,
  formatWeekdayName,
  formatWeekNumber,
  formatWeekTitle,
  formatWorkweek,
  initials,
  telUrl,
} from './format'

/** Wednesday 25 November 2026, 10:00 in the browser's time zone. */
const NOW = new Date('2026-11-25T10:00')

describe('formatMoment', () => {
  it('writes the day with its weekday, a middle dot, then the hour', () => {
    expect(formatMoment(new Date('2026-11-17T11:00').toISOString(), NOW)).toBe('mar. 17 nov. · 11h00')
  })

  it('adds the year when it is not the current one', () => {
    expect(formatMoment(new Date('2027-01-04T09:00').toISOString(), NOW)).toBe('lun. 4 janv. 2027 · 9h00')
  })

  it('reads the moment on the clock of a given time zone', () => {
    expect(formatMoment('2026-11-24T00:05:00+01:00', NOW, 'America/New_York')).toBe('lun. 23 nov. · 18h05')
  })
})

describe('formatHours', () => {
  const at = (moment: string) => new Date(moment).toISOString()

  it('writes only the hours when the range ends on the day it starts', () => {
    expect(formatHours(at('2026-11-29T18:45'), at('2026-11-29T19:15'), NOW)).toBe('18h45 à 19h15')
  })

  it('writes the day it ends on when it is another one', () => {
    expect(formatHours(at('2026-11-29T23:30'), at('2026-11-30T00:30'), NOW)).toBe(
      '23h30 à lun. 30 nov. · 0h30',
    )
  })
})

describe('formatRange', () => {
  const at = (moment: string) => new Date(moment).toISOString()

  it('writes the day once when the range ends on the day it starts', () => {
    expect(formatRange(at('2026-11-20T16:15'), at('2026-11-20T16:45'), NOW)).toBe(
      'ven. 20 nov. · 16h15 à 16h45',
    )
  })

  it('writes both days when the range ends on another day', () => {
    expect(formatRange(at('2026-11-20T16:15'), at('2026-11-21T09:00'), NOW)).toBe(
      'ven. 20 nov. · 16h15 à sam. 21 nov. · 9h00',
    )
  })

  it('reads the range on the clock of a given time zone', () => {
    expect(
      formatRange('2026-11-24T09:00:00+01:00', '2026-11-24T09:15:00+01:00', NOW, 'America/New_York'),
    ).toBe('mar. 24 nov. · 3h00 à 3h15')
  })

  it('writes both days when the range ends on another day on the clock of a given time zone', () => {
    expect(formatRange('2026-11-24T04:50:00Z', '2026-11-24T05:05:00Z', NOW, 'America/New_York')).toBe(
      'lun. 23 nov. · 23h50 à mar. 24 nov. · 0h05',
    )
  })
})

describe('formatDayTitle', () => {
  it('writes the whole day, with a single capital', () => {
    expect(formatDayTitle(new Date('2026-11-17T00:00'))).toBe('Mardi 17 novembre 2026')
  })
})

describe('formatNearDays', () => {
  it('says the month once for days that share it', () => {
    expect(formatNearDays([new Date('2026-12-25T00:00'), new Date('2026-12-26T00:00')])).toBe(
      'ven. 25 et sam. 26 déc.',
    )
  })

  it('says each day’s month when they do not share it', () => {
    expect(formatNearDays([new Date('2026-12-31T00:00'), new Date('2027-01-01T00:00')])).toBe(
      'jeu. 31 déc. et ven. 1 janv.',
    )
  })
})

describe('formatFullDay', () => {
  it('writes the whole day in a sentence or an accessible name', () => {
    expect(formatFullDay(new Date('2026-11-17T00:00'))).toBe('mardi 17 novembre 2026')
  })
})

describe('formatFullMoment', () => {
  it('writes the whole day and the hour of a moment, on the clock of a given time zone, for an accessible name', () => {
    expect(formatFullMoment('2026-11-24T20:00:00Z', 'Asia/Tokyo')).toBe('mercredi 25 novembre 2026 à 5h00')
  })
})

describe('formatMonthTitle', () => {
  it('writes the month and its year, with a single capital', () => {
    expect(formatMonthTitle(new Date('2026-11-17T00:00'))).toBe('Novembre 2026')
  })
})

describe('formatWeekday', () => {
  it('writes the short weekday heading a column of days', () => {
    expect(formatWeekday(new Date('2026-11-17T00:00'))).toBe('mar.')
  })
})

describe('formatWeekdayName', () => {
  it('writes the whole weekday, as a sentence says it', () => {
    expect(formatWeekdayName(new Date('2026-11-29T09:00'))).toBe('dimanche')
  })
})

describe('formatWeekTitle', () => {
  it('writes the first and the last day of the week, its month, its year and its number', () => {
    expect(formatWeekTitle(new Date('2026-11-16T00:00'), new Date('2026-11-22T00:00'))).toBe(
      '16 au 22 nov. 2026 · S47',
    )
  })

  it('writes the month of each day when the week spans two months', () => {
    expect(formatWeekTitle(new Date('2026-11-30T00:00'), new Date('2026-12-06T00:00'))).toBe(
      '30 nov. au 6 déc. 2026 · S49',
    )
  })

  it('writes the year of each day when the week spans two years', () => {
    expect(formatWeekTitle(new Date('2026-12-28T00:00'), new Date('2027-01-03T00:00'))).toBe(
      '28 déc. 2026 au 3 janv. 2027 · S53',
    )
  })
})

describe('formatDayAndWeek', () => {
  it('writes the day, a middle dot, then the number of its week', () => {
    expect(formatDayAndWeek(new Date('2026-11-17T11:00'), NOW)).toBe('mar. 17 nov. · S47')
  })
})

describe('formatWeekNumber', () => {
  it('writes the ISO number of the week a day is in after an S', () => {
    expect(formatWeekNumber(new Date('2027-01-01T10:00'))).toBe('S53')
  })
})

describe('formatWorkweek', () => {
  it('writes the month once when the week stays in it', () => {
    expect(formatWorkweek(new Date('2026-12-21T00:00'), new Date('2026-12-25T00:00'))).toBe('21 – 25 déc.')
  })

  it('writes both months when the week runs over two', () => {
    expect(formatWorkweek(new Date('2026-12-28T00:00'), new Date('2027-01-01T00:00'))).toBe(
      '28 déc. – 1 janv.',
    )
  })
})

describe('formatNearDay', () => {
  it('writes a day of the next year without its year', () => {
    expect(formatNearDay(new Date('2027-01-04T00:00'))).toBe('lun. 4 janv.')
  })
})

describe('formatMonthName', () => {
  it('writes the month a day is in, as a sentence names it', () => {
    expect(formatMonthName(new Date('2026-12-21T00:00'))).toBe('décembre')
  })
})

describe('formatDayTitleAndWeek', () => {
  it('writes the day in full, then its week number', () => {
    expect(formatDayTitleAndWeek(new Date('2026-11-17T11:00'))).toBe('Mardi 17 novembre 2026, semaine 47')
  })
})

describe('initials', () => {
  it('takes the first letter of the first two words', () => {
    expect(initials('Ada Lovelace')).toBe('AL')
  })

  it('keeps two letters at most', () => {
    expect(initials('Jean Paul Sartre')).toBe('JP')
  })

  it('leaves out a tag written in brackets', () => {
    expect(initials('[TEST] Paul Martin')).toBe('PM')
  })

  it('takes the first letter of a word, never a digit', () => {
    expect(initials('3M France')).toBe('MF')
  })

  it('takes an accented letter', () => {
    expect(initials('Élodie François')).toBe('ÉF')
  })

  it('shows a question mark for a name without a letter', () => {
    expect(initials('---')).toBe('?')
  })
})

describe('formatUpcoming', () => {
  const at = (moment: string) => new Date(moment).toISOString()

  it('adds the day said from now to the date, never in its place', () => {
    expect(formatUpcoming(at('2026-11-26T14:00'), NOW)).toBe('jeu. 26 nov. · 14h00 (demain)')
  })

  it('says today beside the date', () => {
    expect(formatUpcoming(at('2026-11-25T16:30'), NOW)).toBe('mer. 25 nov. · 16h30 (aujourd’hui)')
  })

  it('says the date alone for a day already past', () => {
    expect(formatUpcoming(at('2026-11-24T14:00'), NOW)).toBe('mar. 24 nov. · 14h00')
  })

  it('says the day from now until the day after tomorrow', () => {
    expect(formatUpcoming(at('2026-11-27T10:00'), NOW)).toBe('ven. 27 nov. · 10h00 (après-demain)')
  })

  it('says the date alone afterwards', () => {
    expect(formatUpcoming(at('2026-11-28T09:00'), NOW)).toBe('sam. 28 nov. · 9h00')
  })
})

describe('formatDayFromNow', () => {
  it('adds the days gone by to the day, never in its place', () => {
    expect(formatDayFromNow(new Date('2026-11-17T11:00'), NOW)).toBe('mar. 17 nov. (il y a 8 jours)')
  })

  it('counts in weeks from two weeks on', () => {
    expect(formatDayFromNow(new Date('2026-11-11T11:00'), NOW)).toBe('mer. 11 nov. (il y a 2 semaines)')
  })

  it('counts the whole weeks gone by, not those begun', () => {
    expect(formatDayFromNow(new Date('2026-10-01T11:00'), NOW)).toBe('jeu. 1 oct. (il y a 7 semaines)')
  })

  it('counts in months from two months on', () => {
    expect(formatDayFromNow(new Date('2026-09-23T11:00'), NOW)).toBe('mer. 23 sept. (il y a 2 mois)')
  })

  it('counts in years from two years on', () => {
    expect(formatDayFromNow(new Date('2024-11-20T11:00'), NOW)).toBe('mer. 20 nov. 2024 (il y a 2 ans)')
  })

  it('says how far a day to come is', () => {
    expect(formatDayFromNow(new Date('2026-11-29T18:45'), NOW)).toBe('dim. 29 nov. (dans 4 jours)')
  })
})

describe('formatCalendarDayFromNow', () => {
  it('writes a day kept as written, with how far it is from now', () => {
    expect(formatCalendarDayFromNow('2026-11-20', NOW)).toBe('ven. 20 nov. (il y a 5 jours)')
  })
})

describe('formatTimeLeft', () => {
  const at = (moment: string) => new Date(moment)

  // Intl separates a number from its unit by a no-break space
  it('tells how long is left before something starts, in minutes', () => {
    expect(formatTimeLeft('2026-11-13T10:25:00', at('2026-11-13T10:00:00'))).toBe('dans 25\u00a0min')
  })

  it('rounds a minute begun up', () => {
    expect(formatTimeLeft('2026-11-13T10:00:30', at('2026-11-13T10:00:00'))).toBe('dans 1\u00a0min')
  })

  it('tells it in hours from an hour on', () => {
    expect(formatTimeLeft('2026-11-13T11:00:00', at('2026-11-13T10:00:00'))).toBe('dans 1\u00a0h')
  })

  it('tells nothing is left once it started', () => {
    expect(formatTimeLeft('2026-11-13T10:00:00', at('2026-11-13T10:00:00'))).toBeNull()
  })
})

describe('formatHour', () => {
  it('writes the hour the French way', () => {
    expect(formatHour(new Date('2026-11-17T09:05').toISOString())).toBe('9h05')
  })
})

describe('formatCalendarDay', () => {
  it('writes a day kept as written with its weekday, whatever the time zone', () => {
    expect(formatCalendarDay('2026-11-24', NOW)).toBe('mar. 24 nov.')
  })

  it('adds an hour kept as written when there is one', () => {
    expect(formatCalendarDay('2026-11-24', NOW, '08:30')).toBe('mar. 24 nov. · 8h30')
  })
})

describe('formatClockTime', () => {
  it('writes an hour kept as written the French way', () => {
    expect(formatClockTime('08:30')).toBe('8h30')
  })
})

describe('telUrl', () => {
  it('dials the digits of a number written with spaces', () => {
    expect(telUrl('+33 3 88 11 22 33')).toBe('tel:+33388112233')
  })
})

describe('formatSize', () => {
  it('reads a size in the largest unit it reaches', () => {
    expect(formatSize(512)).toBe('512 octets')
    expect(formatSize(2048)).toBe('2 Ko')
    expect(formatSize(1572864)).toBe('1,5 Mo')
  })

  it('reads an empty file in bytes', () => {
    expect(formatSize(0)).toBe('0 octets')
  })
})
