import { useEffect, useState } from 'react'
import { useBusyOn } from '@/shared/api/busy'
import { dayOfIso, isoDayOf } from '@/shared/lib/iso-day'
import { workingDayAfter } from '@/shared/lib/sales-calendar'
import { firstFreeWorkingTime, firstWorkingSlotFrom } from '@/shared/lib/time-slots'
import { useSalesCalendar } from './use-sales-calendar'

type WorkingSlot = { day: string; time: string }

/** After this many working days, the search gives up and keeps the first working slot. */
const DAYS_READ = 10

/** The slot lies between 9:00 and 18:00 on a working day. It is undefined until the hook finds it. */
export function useNextFreeWorkingSlot(
  now: Date,
  durationInMinutes: number,
  searching: boolean,
): WorkingSlot | undefined {
  const calendar = useSalesCalendar(now)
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
