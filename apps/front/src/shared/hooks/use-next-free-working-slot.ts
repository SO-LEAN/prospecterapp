import { useEffect, useState } from 'react'
import { useBusyOn } from '@/shared/api/busy'
import { dayOfIso, isoDayOf } from '@/shared/lib/iso-day'
import { workingDayAfter } from '@/shared/lib/sales-calendar'
import { firstFreeWorkingTime, firstWorkingSlotFrom } from '@/shared/lib/time-slots'
import { useHolidayCalendar } from './use-holiday-calendar'

type WorkingSlot = { day: string; time: string }

/** How many working days the search reads before it gives up and keeps the first working slot. */
const DAYS_READ = 10

/**
 * The first quarter hour, between 9:00 and 18:00 on a working day and after a moment, that none of my planned
 * exchanges takes. It reads my planned exchanges one working day at a time, and is undefined until it has found it.
 */
export function useNextFreeWorkingSlot(
  now: Date,
  durationInMinutes: number,
  searching: boolean,
): WorkingSlot | undefined {
  const calendar = useHolidayCalendar()
  const [search, setSearch] = useState(() => ({
    day: firstWorkingSlotFrom(now, calendar, durationInMinutes)?.day ?? '',
    read: 0,
  }))
  const busy = useBusyOn(searching && search.read < DAYS_READ ? search.day : '')
  const time = busy ? firstFreeWorkingTime(search.day, now, durationInMinutes, busy) : null

  useEffect(() => {
    if (busy && time === null) {
      setSearch(({ day, read }) => ({
        day: isoDayOf(workingDayAfter(dayOfIso(day), calendar, 1)),
        read: read + 1,
      }))
    }
  }, [busy, time, calendar])

  return time ? { day: search.day, time } : undefined
}
