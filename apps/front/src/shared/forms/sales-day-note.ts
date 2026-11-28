import type { TFunction } from 'i18next'
import type { SalesDay } from '@/shared/lib/sales-calendar'

/** What a day is worth for selling, in a few words, or nothing for an ordinary working day. */
export function noteOf(salesDay: SalesDay, t: TFunction): string | null {
  switch (salesDay.nature) {
    case 'weekend':
      return salesDay.holiday ? t(`dates.publicHolidays.${salesDay.holiday}`) : t('dates.salesDay.weekend')
    case 'publicHoliday':
      return t(`dates.publicHolidays.${salesDay.holiday}`)
    case 'bridge':
      return t('dates.salesDay.bridge')
    case 'schoolHolidays':
      return t('dates.salesDay.schoolHolidays')
    case 'workday':
      return null
  }
}
